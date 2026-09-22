<?php

namespace App\Jobs;

use App\Enums\DataImportStatus;
use App\Models\Company;
use App\Models\DataImport;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Import\ImportWriter;
use App\Services\Import\RowValidator;
use App\Services\Import\SpreadsheetReader;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Runs the real import for a DataImport row: re-reads the uploaded file in
 * chunks, re-validates every row, and idempotently upserts valid rows into
 * the target tables (see ImportWriter for the natural key per type).
 *
 * Design choice — re-validate at import time rather than trust the
 * Review-step report: the uploaded file itself cannot change between steps
 * (it's stored once, never re-uploaded), but the master data it resolves
 * foreign references against (products/suppliers/customers/zones) can
 * change in the time between "user reviewed the report" and "user clicked
 * confirm". Re-deriving avoids silently importing rows against
 * since-deleted references. The extra CPU cost is negligible since the
 * file is read chunk-by-chunk either way.
 *
 * Progress (`lignes_ok`/`lignes_ko`) is flushed to the database every
 * `PROGRESS_FLUSH_EVERY` valid rows, not only at the end, so a page polling
 * this row via `router.reload({ only: ['dataImport'] })` sees real
 * progress. Each flushed batch is wrapped in its own DB transaction.
 */
class ProcessDataImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const PROGRESS_FLUSH_EVERY = 100;

    public function __construct(public readonly int $dataImportId) {}

    public function handle(
        SpreadsheetReader $reader,
        RowValidator $validator,
        ImportWriter $writer,
        ExecutiveSummaryCacheVersion $cacheVersion,
    ): void {
        $dataImport = DataImport::findOrFail($this->dataImportId);

        $dataImport->forceFill([
            'statut' => DataImportStatus::EnCours,
            'lignes_ok' => 0,
            'lignes_ko' => 0,
        ])->save();

        $type = $dataImport->type;
        $companyId = $dataImport->company_id;
        $dataImportId = $dataImport->id;
        $mapping = $dataImport->mapping_colonnes ?? [];
        $absolutePath = Storage::disk('local')->path($dataImport->fichier);

        $lookups = $validator->buildLookups($companyId);

        $ok = 0;
        $ko = 0;
        $pendingBatch = [];
        // Agent Stock hook (see dispatch below): cheaply collected in
        // passing, from data the closure already has in hand — no extra
        // query. Only types whose validated row shape carries a product_id
        // (ventes, stocks, commandes) populate this; see the dispatch below
        // for how it's used.
        $affectedProductIds = [];

        try {
            $report = $validator->run(
                $type,
                $mapping,
                $reader->rows($absolutePath),
                $lookups,
                function (int $lineNumber, array $result) use (&$ok, &$ko, &$pendingBatch, &$affectedProductIds, $writer, $type, $companyId, $dataImportId, $dataImport) {
                    if ($result['errors'] !== []) {
                        $ko++;

                        return;
                    }

                    if (isset($result['data']['product_id'])) {
                        $affectedProductIds[(int) $result['data']['product_id']] = true;
                    }

                    $pendingBatch[] = [$lineNumber, $result['data']];
                    $ok++;

                    if (count($pendingBatch) >= self::PROGRESS_FLUSH_EVERY) {
                        $this->flushBatch($writer, $type, $companyId, $dataImportId, $pendingBatch);
                        $pendingBatch = [];
                        $dataImport->forceFill(['lignes_ok' => $ok, 'lignes_ko' => $ko])->save();
                    }
                }
            );

            if ($pendingBatch !== []) {
                $this->flushBatch($writer, $type, $companyId, $dataImportId, $pendingBatch);
            }

            $dataImport->forceFill([
                'lignes_ok' => $report['valides'],
                'lignes_ko' => $report['rejetees'],
                'rapport' => $report,
                'statut' => DataImportStatus::Termine,
            ])->save();

            // business plan §15 (ROI): a company's "activation" is the end
            // of its first successful import, never the date its imported
            // sales history happens to cover — that history is the "before
            // the platform" reference period the ROI feature compares
            // against, so it must stay untouched by this stamp.
            Company::whereKey($companyId)->whereNull('activated_at')->update(['activated_at' => now()]);

            // Agent Stock: recompute stock classifications for whatever this
            // import could plausibly have changed, once the import itself
            // has fully succeeded. 'clients' never affects classification
            // inputs (no product/price/stock/sales data), so it's skipped
            // entirely. For 'ventes'/'stocks'/'commandes', the row shape
            // carries product_id directly, so only the specific affected
            // products are recomputed (collected above, at no extra query
            // cost) instead of the whole company. For 'produits' (a
            // product's own attributes changed, matched by `reference` —
            // resolving that back to an id here would mean re-querying
            // every row) and 'fournisseurs' (any of that supplier's
            // products could be affected, e.g. a changed lead time shifts
            // every one of its products' reorder points), a full,
            // company-wide recompute is used as the documented, acceptable
            // fallback.
            if ($report['valides'] > 0) {
                // Agent Exécutif: raw sales/stock/product data this import
                // just wrote feeds ExecutiveSummaryService's cached résumé
                // (CA, rotation, couverture...) directly — independent of
                // whether RecalculateStockClassification (dispatched below,
                // async) has run yet, since that job only recomputes
                // classification STATUSES, not the underlying sales/stock
                // figures. Invalidating here too (on top of that job's own
                // invalidation at its completion — see its handle()) means
                // the cache is busted as soon as the data that changed it is
                // actually visible, not only once the async reclassification
                // eventually catches up.
                $cacheVersion->invalider($companyId);
            }

            if ($report['valides'] > 0 && $type !== 'clients') {
                $productIds = in_array($type, ['ventes', 'stocks', 'commandes'], true) && $affectedProductIds !== []
                    ? array_keys($affectedProductIds)
                    : null;

                RecalculateStockClassification::dispatch($companyId, $productIds);

                // Agent DLC: same trigger point, same scoping rule as Agent
                // Stock just above — 'stocks' imports change
                // quantite_disponible/dlc directly, 'ventes' changes the
                // sales velocity DlcRiskAnalyzer depends on, and
                // 'produits'/'fournisseurs' can change prix_achat/perissable
                // or a supplier-wide input, hence the same company-wide
                // fallback ($productIds = null) for those two types.
                // RecalculateDlcRisk is a cheap no-op for a company with no
                // perishable products among the affected ids.
                RecalculateDlcRisk::dispatch($companyId, $productIds);
            }
        } catch (Throwable $e) {
            $dataImport->forceFill([
                'lignes_ok' => $ok,
                'lignes_ko' => $ko,
                'statut' => DataImportStatus::Echec,
            ])->save();

            throw $e;
        }
    }

    /**
     * @param  array<int, array{0: int, 1: array<string, mixed>}>  $batch
     */
    private function flushBatch(ImportWriter $writer, string $type, int $companyId, int $dataImportId, array $batch): void
    {
        DB::transaction(function () use ($writer, $type, $companyId, $dataImportId, $batch) {
            foreach ($batch as [$lineNumber, $data]) {
                $writer->write($type, $companyId, $data, $dataImportId, $lineNumber);
            }
        });
    }
}
