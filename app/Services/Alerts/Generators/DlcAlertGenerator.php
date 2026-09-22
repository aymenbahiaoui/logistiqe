<?php

namespace App\Services\Alerts\Generators;

use App\Enums\AlertLevel;
use App\Enums\DlcEscalationLevel;
use App\Models\Company;
use App\Models\DlcRiskAssessment;
use App\Models\StockItem;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertGenerator;

/**
 * The dedicated DLC AlertGenerator (`agent_dlc`) — takes over DLC alerting
 * ENTIRELY from Agent Stock's coarse `DlcProche` status. See
 * App\Services\Alerts\Generators\StockAlertGenerator's docblock for the
 * surgical, documented change that stops it from emitting an alert for
 * `DlcProche`: this generator's per-lot, quantified analysis
 * (App\Services\Dlc\DlcRiskAnalyzer, persisted to `dlc_risk_assessments` by
 * App\Jobs\RecalculateDlcRisk) is strictly more detailed and actionable
 * about the exact same underlying situation, so surfacing both would just
 * be duplicate/conflicting noise about the same lot.
 *
 * ## `alertable` choice: StockItem, not Product
 *
 * App\Services\Alerts\Generators\StockAlertGenerator points `alertable` at
 * the Product because `stock_classifications` is genuinely one row per
 * PRODUCT (a single cascade-resolved status). This module's whole reason to
 * exist is the opposite: two lots of the SAME product can be at very
 * different escalation levels (different DLC dates, same velocity) — an
 * alert scoped to the product would either merge two distinct situations
 * into one confusing message or arbitrarily pick one lot to represent both.
 * `Alert::alertable()` is a plain morph and works identically with either
 * model, so StockItem (the lot itself) is used here for precision, at the
 * cost of potentially several open DLC alerts per product — an accepted,
 * deliberate trade-off given the module's stated purpose.
 *
 * ## `type`: ONE stable value across every escalation level
 *
 * Unlike StockAlertGenerator (one `type` string PER classification status,
 * since a product's classification genuinely changes KIND when it moves
 * from e.g. Surstock to RotationFaible), the 4 DlcEscalationLevel stages are
 * a single continuous ladder for the SAME lot getting more or less urgent
 * over time. Using one `type` = 'dlc_risque' for all 4 levels lets
 * App\Services\Alerts\AlertEngine's existing escalation detection
 * (`estEscalade()` in `mettreAJour()`) do its job: the SAME alert row is
 * updated in place as a lot moves from Promotion to Destockage to
 * Liquidation (with a `mise_a_jour`/escalade history entry each time),
 * rather than resolving one alert and opening an unrelated new one at every
 * transition and losing the lot's `premiere_detection_le` continuity.
 *
 * ## Niveau mapping (VenteNormaleRenforcee is skipped entirely)
 *
 * - VenteNormaleRenforcee: NOT alert-worthy — no candidate is produced at
 *   all (this is the "healthy" end of the ladder; the mission explicitly
 *   calls out not creating noise for a lot merely being watched). Any
 *   previously-open `dlc_risque` alert for this lot is therefore
 *   auto-resolved by AlertEngine::resoudreDisparues() once it drops back to
 *   this level, exactly as intended.
 * - Promotion -> Vigilance: an early warning, still fully recoverable with
 *   a modest markdown.
 * - Destockage -> ActionRequise: at this stage the ratio is < 1.0 — the lot
 *   provably will NOT clear in time at the current pace without active
 *   intervention. Per the same reasoning StockAlertGenerator already
 *   documents for its own hard-deadline statuses (DlcProche, RisqueRupture
 *   -> ActionRequise), a lot that cannot self-resolve is action-requise,
 *   not merely a thing to watch — so the cutoff is placed here rather than
 *   at Liquidation.
 * - Liquidation -> ActionRequise: the most severe stage, obviously
 *   action-requise.
 */
final class DlcAlertGenerator implements AlertGenerator
{
    public function nomAgent(): string
    {
        return 'agent_dlc';
    }

    /**
     * @param  array<int, int>|null  $perimetre  Stock item ids (see this
     *     generator's docblock — the perimeter is lot-scoped here, unlike
     *     StockAlertGenerator's product-scoped perimeter).
     */
    public function genererAlertes(Company $company, ?array $perimetre = null): array
    {
        $query = DlcRiskAssessment::where('company_id', $company->id)
            ->where('niveau_escalade', '!=', DlcEscalationLevel::VenteNormaleRenforcee->value)
            ->with(['stockItem', 'product']);

        if ($perimetre !== null) {
            $query->whereIn('stock_item_id', $perimetre);
        }

        return $query->get()
            ->filter(fn (DlcRiskAssessment $assessment): bool => $assessment->stockItem !== null)
            ->map(fn (DlcRiskAssessment $assessment): AlertCandidate => $this->candidat($assessment))
            ->values()
            ->all();
    }

    private function candidat(DlcRiskAssessment $assessment): AlertCandidate
    {
        $niveau = $assessment->niveau_escalade === DlcEscalationLevel::Promotion
            ? AlertLevel::Vigilance
            : AlertLevel::ActionRequise;

        $echeance = $assessment->stockItem?->dlc;

        return new AlertCandidate(
            type: 'dlc_risque',
            niveau: $niveau,
            alertableType: StockItem::class,
            alertableId: $assessment->stock_item_id,
            titre: sprintf('%s — %s (lot %s)', $assessment->niveau_escalade->label(), $assessment->product?->designation ?? '—', $assessment->stockItem?->lot ?? $assessment->stock_item_id),
            explication: $assessment->explication,
            actionRecommandee: $assessment->action_recommandee,
            echeance: $echeance,
            donnees: [
                'niveauEscalade' => $assessment->niveau_escalade->value,
                'joursRestants' => $assessment->jours_restants,
                'ratio' => $assessment->ratio !== null ? (float) $assessment->ratio : null,
                'quantiteNonEcoulee' => (float) $assessment->quantite_non_ecoulee,
                'coutEstime' => (float) $assessment->valeur_a_risque,
            ],
            // No montantEnJeuDh/confiance — same reasoning as
            // StockAlertGenerator: a single lot's value at risk is not
            // comparable to total company CA, and this alert is already
            // gated by a genuine, real deadline (days remaining before
            // expiry), not the kind of noise materiality gating targets.
        );
    }
}
