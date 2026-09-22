<?php

namespace App\Services\Alerts\Generators;

use App\Enums\AlertLevel;
use App\Models\Company;
use App\Models\FifoViolation;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertGenerator;

/**
 * Agent Entrepôt's AlertGenerator (`agent_entrepot`) — turns a detected FIFO
 * violation (App\Services\Entrepot\FifoController, wired into
 * App\Observers\StockMovementObserver) into an AlertCandidate.
 *
 * ## `alertable`: the FifoViolation row itself, not the Product
 *
 * A product can rack up several distinct FIFO violations over time (a
 * different `sortie` each time); each one is its own incident with its own
 * pair of lots and its own quantities, so — same reasoning
 * App\Services\Alerts\Generators\DlcAlertGenerator's docblock already gives
 * for pointing at the StockItem lot rather than the Product — the alertable
 * here is the individual App\Models\FifoViolation row. This also makes the
 * perimeter scoping trivial and exact: the observer always calls
 * AlertEngine::executer() with `$perimetre = [$violation->id]`, so
 * processing one violation can structurally never touch any other
 * violation's alert (different alertable_id), whether that other violation
 * belongs to the same product or a different one.
 *
 * ## Why these alerts are never auto-resolved by a full-company run
 *
 * `fifo_violations` is append-only (see its migration) — a violation, once
 * it happened, stays a true fact forever; there is no "current state" that
 * could make it stop being true the way a stock classification or a DLC
 * ratio can improve. So `genererAlertes()` with no perimeter (a hypothetical
 * full-company sweep) would re-emit a candidate for EVERY violation row that
 * ever existed, which would keep every agent_entrepot alert perpetually
 * open rather than ever letting AlertEngine::resoudreDisparues() close one —
 * this is intentional: a past FIFO violation is closed only by an explicit
 * user action (marquer traitée / ignorer via App\Http\Controllers\
 * AlertController), never automatically. In practice nothing in this
 * codebase calls this generator without a perimeter — the only call site is
 * the observer above, always scoped to the one violation it just detected.
 *
 * ## No overlap with other agents
 *
 * `agent_emetteur` = 'agent_entrepot' and `type` = 'fifo_violation' are both
 * unique to this generator, and `alertable_type` = FifoViolation::class is a
 * model no other generator ever points at (Agent Stock points at Product,
 * Agent DLC points at StockItem) — AlertEngine's matching key
 * (company, agent_emetteur, type, alertable_type, alertable_id) can
 * therefore never collide with an alert from StockAlertGenerator,
 * DlcAlertGenerator, ForecastAlertGenerator or SupplierAlertGenerator.
 */
final class EntrepotAlertGenerator implements AlertGenerator
{
    public function nomAgent(): string
    {
        return 'agent_entrepot';
    }

    /**
     * @param  array<int, int>|null  $perimetre  FifoViolation ids.
     */
    public function genererAlertes(Company $company, ?array $perimetre = null): array
    {
        $query = FifoViolation::where('company_id', $company->id)
            ->with(['product', 'stockItem', 'lotPlusAncien']);

        if ($perimetre !== null) {
            $query->whereIn('id', $perimetre);
        }

        return $query->get()
            ->filter(fn (FifoViolation $violation): bool => $violation->product !== null && $violation->lotPlusAncien !== null)
            ->map(fn (FifoViolation $violation): AlertCandidate => $this->candidat($violation))
            ->values()
            ->all();
    }

    private function candidat(FifoViolation $violation): AlertCandidate
    {
        $designation = $violation->product->designation;
        $lotPlusAncien = $violation->lotPlusAncien->lot ?? (string) $violation->lotPlusAncien->id;
        $lotSorti = $violation->stockItem?->lot ?? (string) $violation->stock_item_id;

        return new AlertCandidate(
            type: 'fifo_violation',
            niveau: AlertLevel::Vigilance,
            alertableType: FifoViolation::class,
            alertableId: $violation->id,
            titre: sprintf('Sortie hors FIFO — %s', $designation),
            explication: sprintf(
                'Un lot plus récent du produit %s (lot %s) a été sorti avant un lot plus ancien (lot %s, %s unité(s) restante(s)) : '.
                    'le lot ancien continue d\'immobiliser de la valeur et risque la péremption ou l\'obsolescence avant d\'être écoulé.',
                $designation,
                $lotSorti,
                $lotPlusAncien,
                number_format((float) $violation->quantite_restante_lot_plus_ancien, 3),
            ),
            actionRecommandee: sprintf(
                'Reprioriser les prochaines sorties du produit %s sur le lot le plus ancien (lot %s).',
                $designation,
                $lotPlusAncien,
            ),
            echeance: $violation->lotPlusAncien->dlc,
            donnees: [
                'stockMovementId' => $violation->stock_movement_id,
                'lotSortiId' => $violation->stock_item_id,
                'lotPlusAncienId' => $violation->lot_plus_ancien_stock_item_id,
                'quantiteRestanteLotPlusAncien' => (float) $violation->quantite_restante_lot_plus_ancien,
                'detecteeLe' => $violation->detectee_le?->format('Y-m-d H:i:s'),
            ],
        );
    }
}
