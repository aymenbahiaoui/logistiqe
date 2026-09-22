<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\DlcLossHistoryEntry;
use App\Models\StockItem;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Real "pertes DLC" detection — closes the Prompt 9 gap where
 * App\Services\Executive\Results\PertesDlcEviteesResult::$montant was
 * hardcoded to 0.0 for lack of any traceable loss data.
 *
 * ## Why detection, not a stock-movement/write-off workflow
 *
 * App\Enums\MovementType has no 'perte'/'expiration' case (confirmed by
 * reading it before writing this job), and inventing one is explicitly out
 * of scope: this job NEVER mutates `stock_items.quantite_disponible` — it
 * only DETECTS a real, already-existing fact (a lot's DLC has passed while
 * stock remains on hand) and accumulates its monetary value into
 * `dlc_loss_history` for reporting. Writing off the physical stock (the
 * actual inventory adjustment) stays a separate, not-yet-built workflow.
 *
 * ## Dedup mechanism — never counting the same lot's loss twice
 *
 * `stock_items.perte_dlc_constatee_le` (nullable timestamp, added
 * specifically for this) is stamped the first time a lot is counted here.
 * Every run of this job only ever selects lots where that column is still
 * NULL (`whereNull('perte_dlc_constatee_le')`), so a lot counted last night
 * can never contribute again tonight, next week, or after any number of
 * re-runs — the accumulation into `dlc_loss_history.valeur_reellement_perdue`
 * is therefore idempotent per stock_item id, by construction, without
 * needing a separate junction table.
 *
 * ## Which month a loss lands in
 *
 * The month it was DETECTED (i.e. "now", when this job runs), not the
 * lot's own DLC date — a lot could expire over a weekend and only be swept
 * up by the next nightly run; backdating to the DLC date would require
 * reopening/re-upserting a potentially already-closed prior month's row for
 * a rounding-error's worth of lag, which isn't worth the complexity for a
 * monthly reporting figure. Documented as a deliberate, minor approximation.
 */
class DetectDlcLosses implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $companyId) {}

    public function handle(): void
    {
        $company = Company::find($this->companyId);

        if ($company === null) {
            return;
        }

        $maintenant = CarbonImmutable::now();
        $moisCourant = $maintenant->startOfMonth()->toDateString();

        $lotsExpires = StockItem::where('company_id', $this->companyId)
            ->whereNotNull('dlc')
            ->whereDate('dlc', '<', $maintenant->toDateString())
            ->where('quantite_disponible', '>', 0)
            ->whereNull('perte_dlc_constatee_le')
            ->with('product:id,prix_achat')
            ->get();

        if ($lotsExpires->isEmpty()) {
            return;
        }

        $totalPerdu = 0.0;
        $idsComptabilises = [];

        foreach ($lotsExpires as $lot) {
            if ($lot->product === null) {
                continue;
            }

            $totalPerdu += (float) $lot->quantite_disponible * (float) $lot->product->prix_achat;
            $idsComptabilises[] = $lot->id;
        }

        if ($idsComptabilises === []) {
            return;
        }

        DB::transaction(function () use ($company, $moisCourant, $totalPerdu, $idsComptabilises, $maintenant) {
            // whereDate(), not where(): Eloquent's `date` cast persists
            // `mois` as a full "Y-m-d H:i:s" value even though the column
            // itself is a plain DATE — a plain where() against the raw
            // "Y-m-d" string never matches an existing row, and would
            // insert a duplicate every run instead of accumulating onto it.
            // Same pitfall App\Services\Import\ImportWriter::
            // firstOrNewByDate() already documents/works around for this
            // codebase's other date-based natural keys.
            $ligne = DlcLossHistoryEntry::where('company_id', $company->id)
                ->whereDate('mois', $moisCourant)
                ->lockForUpdate()
                ->first();

            if ($ligne === null) {
                DlcLossHistoryEntry::create([
                    'company_id' => $company->id,
                    'mois' => $moisCourant,
                    'valeur_a_risque_detectee' => 0.0,
                    'valeur_reellement_perdue' => $totalPerdu,
                ]);
            } else {
                $ligne->increment('valeur_reellement_perdue', $totalPerdu);
            }

            // Stamped LAST, inside the same transaction as the ledger
            // write: if anything above fails, these lots remain eligible
            // for the next run instead of being silently dropped.
            StockItem::whereIn('id', $idsComptabilises)->update(['perte_dlc_constatee_le' => $maintenant]);
        });
    }
}
