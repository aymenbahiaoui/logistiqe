<?php

namespace App\Services\Achats;

use App\Enums\PurchaseOrderStatus;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Services\Achats\Exceptions\TransitionInvalidePurchaseOrderException;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\SupplierAlertGenerator;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use Carbon\CarbonImmutable;

/**
 * Records a reception event against a `confirmee` (or already
 * `partiellement_recue`, for a second/later partial delivery) purchase
 * order: per-line received quantity (accumulated on top of whatever was
 * already received in an earlier reception event — a single order can be
 * received in several trips), a per-line incident flag + motif, and the
 * header's `date_reception_reelle`. Decides partiellement_recue vs. recue
 * from whether every line is now fully received
 * (PurchaseOrderLine::estEntierementRecue(), reused rather than
 * re-implemented). This is the one piece of genuine business logic the
 * mission calls out explicitly to keep out of the controller.
 *
 * Quantity discrepancies are not summarised into a single number here: the
 * per-line `quantite_commandee` vs. `quantite_recue` (and each line's
 * already-existing `quantiteRestante()`) is enough for callers (the fiche
 * fournisseur page, Achats.jsx) to display the gap directly — recomputing a
 * derived "écart total" here would just be one more number to keep in sync.
 */
final class PurchaseOrderReceptionService
{
    public function __construct(
        private readonly AlertEngine $alertEngine,
        private readonly ExecutiveSummaryCacheVersion $cacheVersion,
    ) {}

    /**
     * @param  array<int, array{purchase_order_line_id: int, quantite_recue: float|string, incident?: bool, motif_incident?: ?string, prix_unitaire_recu?: float|string|null}>  $lignes
     */
    public function receptionner(PurchaseOrder $purchaseOrder, array $lignes, ?string $dateReceptionReelle = null): void
    {
        $statutsAutorises = [PurchaseOrderStatus::Confirmee, PurchaseOrderStatus::PartiellementRecue];

        if (! in_array($purchaseOrder->statut, $statutsAutorises, true)) {
            throw new TransitionInvalidePurchaseOrderException(sprintf(
                'Action impossible : une réception ne peut être enregistrée que pour une commande « %s » ou '.
                    '« %s » (statut actuel : « %s »).',
                PurchaseOrderStatus::Confirmee->label(),
                PurchaseOrderStatus::PartiellementRecue->label(),
                $purchaseOrder->statut->label(),
            ));
        }

        $purchaseOrder->load('lines');
        $lignesParId = $purchaseOrder->lines->keyBy('id');

        foreach ($lignes as $donneesLigne) {
            $ligne = $lignesParId->get((int) $donneesLigne['purchase_order_line_id']);

            if ($ligne === null) {
                // Ligne n'appartenant pas à cette commande (id invalide/
                // usurpé) : ignorée silencieusement plutôt que de planter la
                // réception des autres lignes valides.
                continue;
            }

            $incident = (bool) ($donneesLigne['incident'] ?? false);
            $quantiteAjoutee = max(0.0, (float) $donneesLigne['quantite_recue']);
            $prixRecu = $donneesLigne['prix_unitaire_recu'] ?? null;

            $ligne->update([
                'quantite_recue' => (float) $ligne->quantite_recue + $quantiteAjoutee,
                'incident' => $incident,
                'motif_incident' => $incident ? ($donneesLigne['motif_incident'] ?? null) : null,
                // Never overwrites an already-recorded price with a blank
                // one on a later, partial reception of the same line.
                'prix_unitaire_recu' => ($prixRecu !== null && $prixRecu !== '') ? (float) $prixRecu : $ligne->prix_unitaire_recu,
            ]);
        }

        $purchaseOrder->load('lines');
        $entierementRecue = $purchaseOrder->lines->isNotEmpty()
            && $purchaseOrder->lines->every(fn ($ligne): bool => $ligne->estEntierementRecue());

        $purchaseOrder->update([
            'statut' => ($entierementRecue ? PurchaseOrderStatus::Recue : PurchaseOrderStatus::PartiellementRecue)->value,
            'date_reception_reelle' => $dateReceptionReelle ?? CarbonImmutable::now()->toDateString(),
        ]);

        // Agent Approvisionnement: a reception is the natural moment new
        // lateness/incident data for this supplier appears — recompute its
        // recurring-lateness alert immediately rather than waiting for the
        // nightly full sweep (see SupplierAlertGenerator's docblock and
        // App\Console\Commands\RecalculateSupplierAlertsCommand). Perimeter-
        // scoped to this one supplier, same discipline as every other
        // AlertEngine call site in this codebase (see
        // App\Jobs\RecalculateStockClassification for the precedent).
        $company = Company::find($purchaseOrder->company_id);
        if ($company !== null && $purchaseOrder->supplier_id !== null) {
            $this->alertEngine->executer($company, new SupplierAlertGenerator, [$purchaseOrder->supplier_id]);
        }

        // A received price just landed on `purchase_order_lines` — Agent
        // Exécutif's cached résumé, App\Services\Roi\RoiSummaryService and
        // App\Services\Achats\PrixAchatAnalyzer all read from it, so this
        // reception must invalidate the same shared cache version every
        // other data-changing event already bumps.
        $this->cacheVersion->invalider($purchaseOrder->company_id);
    }
}
