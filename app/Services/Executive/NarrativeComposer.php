<?php

namespace App\Services\Executive;

use App\Services\Executive\Results\PertesDlcEviteesResult;
use App\Services\Executive\Results\TopAlerteResult;
use App\Support\Money;

/**
 * Composes the 2-4 sentence French "synthèse narrative" shown in
 * LogisticsDashboard.jsx's page header (replacing its hardcoded subtitle —
 * see resources/js/Pages/LogisticsDashboard.jsx's PageHeader), in the exact
 * register of the target example:
 *
 * "Les ventes de la gamme A diminuent depuis six semaines. Le stock
 * représente encore cinq mois de ventes. 18 % des produits concernés
 * approchent de leur seuil DLC. Action recommandée : accélérer les ventes
 * avant de renouveler la commande."
 *
 * Every sentence is built from an ALREADY-COMPUTED real fact handed in by
 * ExecutiveSummaryService — this class does no detection/analysis of its
 * own (no re-running UnderperformanceDetector, no re-deriving thresholds):
 * it is pure composition, kept separate from ExecutiveSummaryService per
 * CLAUDE.md's "one class, one responsibility" spirit and the mission's own
 * explicit instruction to give this its own small class.
 */
final class NarrativeComposer
{
    /**
     * @param  ?string  $sousPerformanceTexte  The FIRST sentence of an
     *         already-open sous_performance Alert's own `explication` (see
     *         App\Services\Forecasting\UnderperformanceDetector — a genuine
     *         decline's explication already starts with "Les ventes de X
     *         diminuent depuis Y semaines."), or null when no such alert is
     *         open. Reused verbatim, never recomputed here.
     * @param  ?float  $couvertureMoyenneJours  Agent Exécutif's own
     *         "couverture moyenne" KPI value (days), or null when it
     *         couldn't be computed for any product this period.
     * @param  float  $pourcentageDlcProche  % of active products currently
     *         classified DlcProche (0.0 when none).
     * @param  ?TopAlerteResult  $alertePrioritaire  The #1 entry of the
     *         already-computed, already-sorted "top alertes Action requise"
     *         list, or null when that list is empty.
     * @param  ?PertesDlcEviteesResult  $pertesDlcEvitees  Agent Exécutif's
     *         own "pertes DLC évitées" KPI (see
     *         ExecutiveSummaryService::pertesDlcEvitees()) — now a REAL,
     *         traceable figure (App\Models\DlcLossHistoryEntry), no longer
     *         the earlier hardcoded 0.0 placeholder. Optional/nullable to
     *         keep this an additive, backward-compatible signature change;
     *         null (or a non-positive `montant`) simply omits the sentence.
     * @param  ?string  $geographieTexte  The FIRST sentence of the most
     *         severe currently-open `geographie_zone` Alert's own
     *         `explication` (see App\Services\Alerts\Generators\
     *         GeographieAlertGenerator), or null when no such alert is
     *         open. Reused verbatim, never recomputed here — same posture
     *         as `$sousPerformanceTexte`.
     * @param  ?string  $roiTexte  business plan §15's monthly ROI headline
     *         (see App\Services\Roi\RoiSummaryService), or null when the
     *         company has less than a month of measurement ("en cours de
     *         mesure" — nothing to report yet). Deliberately placed ahead of
     *         the couverture/DLC%/pertes-DLC/action-recommandée phrases
     *         (business plan §15's argument de vente principal) but AFTER
     *         sous-performance/géographie (the dashboard's job is still to
     *         surface problems first) — the cap stays at 6, unchanged, so
     *         adding this phrase means it REPLACES whichever of the four
     *         phrases below it would otherwise have been the weakest
     *         (dropped by the `array_slice` below), never appended beyond
     *         the cap. Le business plan impose la simplicité : une seule
     *         phrase ROI, jamais plus.
     */
    public function composer(
        ?string $sousPerformanceTexte,
        ?float $couvertureMoyenneJours,
        float $pourcentageDlcProche,
        ?TopAlerteResult $alertePrioritaire,
        ?PertesDlcEviteesResult $pertesDlcEvitees = null,
        ?string $geographieTexte = null,
        ?string $roiTexte = null,
    ): string {
        $phrases = [];

        if ($sousPerformanceTexte !== null) {
            $phrases[] = $sousPerformanceTexte;
        }

        if ($geographieTexte !== null) {
            $phrases[] = $geographieTexte;
        }

        if ($roiTexte !== null) {
            $phrases[] = $roiTexte;
        }

        if ($couvertureMoyenneJours !== null && $couvertureMoyenneJours > 0.0) {
            $phrases[] = sprintf(
                'Le stock représente encore %s mois de ventes.',
                $this->formatNombre($couvertureMoyenneJours / 30.0),
            );
        }

        // Rounding noise below 0.5% is not worth a sentence of its own.
        if ($pourcentageDlcProche >= 0.5) {
            $phrases[] = sprintf(
                '%s %% des produits actifs approchent de leur seuil DLC.',
                number_format($pourcentageDlcProche, 0, ',', ' '),
            );
        }

        // Rounding noise on a tiny avoided-loss figure isn't worth a
        // sentence either (mirrors the >= 0.5 threshold just above for the
        // DLC percentage).
        if ($pertesDlcEvitees !== null && $pertesDlcEvitees->montant >= 1.0) {
            $phrases[] = sprintf(
                'La surveillance DLC a permis d\'éviter environ %s de pertes sur la période.',
                Money::dh($pertesDlcEvitees->montant),
            );
        }

        if ($alertePrioritaire !== null && $alertePrioritaire->actionRecommandee !== null && $alertePrioritaire->actionRecommandee !== '') {
            $phrases[] = sprintf(
                'Action recommandée : %s',
                lcfirst(rtrim($alertePrioritaire->actionRecommandee)),
            );
        }

        if ($phrases === []) {
            // Deliberate fallback per the mission spec: when nothing is
            // genuinely noteworthy (all KPIs healthy, no action_requise
            // alerts open), a short, honest, positive sentence is produced
            // instead of forcing a fabricated problem into the narrative.
            return 'Aucune anomalie majeure détectée sur la période : les indicateurs logistiques sont '.
                'stables et aucune alerte prioritaire n\'est actuellement ouverte.';
        }

        // Cap stays at 6 (business plan §15: "le business plan impose la
        // simplicité"). Up to 7 candidate phrases can now exist (the ROI
        // phrase added above), so this slice can genuinely drop the weakest
        // one now, instead of being a purely defensive no-op like before —
        // by construction (insertion order above = priority order), that's
        // always the LAST phrase still standing, never sous-performance,
        // géographie or ROI itself.
        return implode(' ', array_slice($phrases, 0, 6));
    }

    /**
     * French decimal formatting (comma separator) with trailing zeros
     * trimmed, e.g. 5.0 -> "5", 4.7 -> "4,7".
     */
    private function formatNombre(float $valeur): string
    {
        $texte = number_format($valeur, 1, ',', ' ');

        return rtrim(rtrim($texte, '0'), ',');
    }
}
