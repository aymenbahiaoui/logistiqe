<?php

namespace App\Services\Commercial;

use App\Enums\SituationSousPerformance;
use App\Services\Commercial\Results\SousPerformanceResult;
use App\Services\Forecasting\EcartAnalyzer;
use App\Services\Forecasting\Results\UnderperformanceResult;
use App\Services\Forecasting\UnderperformanceDetector;
use App\Services\Logistics\Confidence;

/**
 * Business plan §5's three-reference sous-performance detection: compares
 * one scope's (produit/gamme/marque/global) realized sales for the current
 * period against its objectif (App\Models\SalesTarget, pro-rata'd to the
 * elapsed fraction of the period), its own recent history
 * (App\Services\Forecasting\UnderperformanceDetector, unchanged, reused as
 * a building block), and the demand forecast that had been emitted for it
 * (via a precomputed écart from App\Services\Forecasting\EcartAnalyzer,
 * itself unchanged and reused).
 *
 * Deliberately a NEW composing class rather than added methods on
 * UnderperformanceDetector: that class is already tested and used as-is by
 * App\Console\Commands\RunForecastCommand for the simpler, historique-only
 * `sous_performance` alert — this class composes it (and EcartAnalyzer)
 * rather than risking its existing behavior. Stays pure PHP: no Eloquent
 * query happens here, the caller (App\Console\Commands\
 * AnalyzeSalesUnderperformanceCommand) resolves every input.
 *
 * ## The three signals and the four situations
 *
 * - `enRetardObjectif`: taux d'atteinte de l'objectif pro-rata'd < (100 -
 *   seuil). `null` (never true) when no objectif is configured for this
 *   scope+période — the detector falls back to the other two signals
 *   without ever failing (per the spec's explicit instruction).
 * - `enBaisseHistorique`: UnderperformanceDetector::detecter()'s own
 *   verdict, unchanged.
 * - `enDecrochagePrevision`: a precomputed écart-vs-prévision (from
 *   EcartAnalyzer::analyser(), evaluated against a App\Models\
 *   ForecastSnapshot by the caller) at or below -seuil. `null` (never true)
 *   when no evaluated snapshot exists yet.
 *
 * Exactly one signal true -> its own named SituationSousPerformance. Two or
 * more true -> Combinaison (the spec's "la plus grave"; see that enum's
 * docblock for why 2-out-of-3 is folded into the same bucket as all three).
 * None true -> Aucune.
 */
final class SousPerformanceAnalyzer
{
    /** Below this many DH, a montant objectif is treated as negligible (same spirit as EcartAnalyzer's SEUIL_REFERENCE_NEGLIGEABLE). */
    private const SEUIL_MONTANT_NEGLIGEABLE_DH = 50.0;

    /** Below this many units, a quantité objectif is treated as negligible. */
    private const SEUIL_QUANTITE_NEGLIGEABLE = 0.5;

    public function __construct(
        private readonly UnderperformanceDetector $underperformanceDetector,
        private readonly EcartAnalyzer $ecartAnalyzer,
    ) {}

    public function analyser(
        string $libelle,
        array $ventesHebdomadaires,
        float $seuilBaisseSignificativePourcentage,
        int $seuilBaisseDureeSemaines,
        float $quantiteRealiseePeriode,
        float $montantRealiseePeriodeDh,
        ?ObjectifPeriodeInput $objectif,
        float $seuilRetardObjectifPourcentage,
        ?float $ecartVsPrevisionPourcentage,
        float $seuilDecrochagePrevisionPourcentage,
    ): SousPerformanceResult {
        [$tauxAtteinte, $ecartQuantite, $ecartMontantDh] = $this->comparerObjectif(
            $objectif,
            $quantiteRealiseePeriode,
            $montantRealiseePeriodeDh,
        );

        $historique = $this->underperformanceDetector->detecter(
            $libelle,
            $ventesHebdomadaires,
            $seuilBaisseSignificativePourcentage,
            $seuilBaisseDureeSemaines,
        );

        $enRetardObjectif = $tauxAtteinte !== null && $tauxAtteinte < (100.0 - $seuilRetardObjectifPourcentage);
        $enBaisseHistorique = $historique->enDeclin;
        $enDecrochagePrevision = $ecartVsPrevisionPourcentage !== null
            && $ecartVsPrevisionPourcentage <= -$seuilDecrochagePrevisionPourcentage;

        $nombreSignaux = (int) $enRetardObjectif + (int) $enBaisseHistorique + (int) $enDecrochagePrevision;

        $situation = match (true) {
            $nombreSignaux >= 2 => SituationSousPerformance::Combinaison,
            $enRetardObjectif => SituationSousPerformance::RetardObjectif,
            $enBaisseHistorique => SituationSousPerformance::BaisseHistorique,
            $enDecrochagePrevision => SituationSousPerformance::DecrochagePrevision,
            default => SituationSousPerformance::Aucune,
        };

        $confiance = $this->confiance($tauxAtteinte, $historique->confidence, $ecartVsPrevisionPourcentage);

        $explication = $this->expliquer(
            $libelle,
            $situation,
            $tauxAtteinte,
            $ecartMontantDh,
            $historique,
            $ecartVsPrevisionPourcentage,
        );

        return new SousPerformanceResult(
            situation: $situation,
            tauxAtteinteObjectifPourcentage: $tauxAtteinte,
            ecartObjectifQuantite: $ecartQuantite,
            ecartObjectifMontantDh: $ecartMontantDh,
            historique: $historique,
            ecartVsPrevisionPourcentage: $ecartVsPrevisionPourcentage,
            confiance: $confiance,
            explication: $explication,
        );
    }

    /**
     * @return array{0: ?float, 1: ?float, 2: ?float} [tauxAtteintePourcentage, ecartQuantite, ecartMontantDh]
     */
    private function comparerObjectif(?ObjectifPeriodeInput $objectif, float $quantiteRealisee, float $montantRealiseeDh): array
    {
        if ($objectif === null || $objectif->joursTotalPeriode <= 0) {
            return [null, null, null];
        }

        $fraction = min(1.0, max(0.0, $objectif->joursEcoulesDansLaPeriode / $objectif->joursTotalPeriode));

        $quantiteProRata = $objectif->quantiteCible !== null ? $objectif->quantiteCible * $fraction : null;
        $montantProRata = $objectif->montantCibleDh !== null ? $objectif->montantCibleDh * $fraction : null;

        $ecartQuantite = $quantiteProRata !== null ? $quantiteRealisee - $quantiteProRata : null;
        $ecartMontantDh = $montantProRata !== null ? $montantRealiseeDh - $montantProRata : null;

        // Prefer the montant axis for the headline "taux d'atteinte" (the
        // spec's own example — "62% de l'objectif" — is expressed in DH,
        // the more universally meaningful axis for a dirigeant), falling
        // back to quantité only when no montant target was set.
        $tauxAtteinte = match (true) {
            $montantProRata !== null && abs($montantProRata) >= self::SEUIL_MONTANT_NEGLIGEABLE_DH
                => ($montantRealiseeDh / $montantProRata) * 100.0,
            $quantiteProRata !== null && abs($quantiteProRata) >= self::SEUIL_QUANTITE_NEGLIGEABLE
                => ($quantiteRealisee / $quantiteProRata) * 100.0,
            default => null,
        };

        return [$tauxAtteinte, $ecartQuantite, $ecartMontantDh];
    }

    private function confiance(?float $tauxAtteinte, Confidence $confianceHistorique, ?float $ecartVsPrevisionPourcentage): Confidence
    {
        $signauxDisponibles = (int) ($tauxAtteinte !== null) + 1 + (int) ($ecartVsPrevisionPourcentage !== null);

        return match (true) {
            $signauxDisponibles >= 3 => $confianceHistorique,
            $signauxDisponibles === 2 => Confidence::laPlusFaible($confianceHistorique, Confidence::Moyenne),
            default => Confidence::laPlusFaible($confianceHistorique, Confidence::Faible),
        };
    }

    private function expliquer(
        string $libelle,
        SituationSousPerformance $situation,
        ?float $tauxAtteinte,
        ?float $ecartMontantDh,
        UnderperformanceResult $historique,
        ?float $ecartVsPrevisionPourcentage,
    ): string {
        if ($situation === SituationSousPerformance::Aucune) {
            return sprintf('Aucune sous-performance détectée pour %s sur les trois références (objectif, historique, prévision).', $libelle);
        }

        $phrases = [];

        if ($tauxAtteinte !== null) {
            $phrases[] = $ecartMontantDh !== null
                ? sprintf(
                    '%s : %.0f%% de l\'objectif atteint à ce jour, écart de %s DH.',
                    $libelle,
                    $tauxAtteinte,
                    number_format(abs($ecartMontantDh), 0, ',', ' '),
                )
                : sprintf('%s : %.0f%% de l\'objectif atteint à ce jour.', $libelle, $tauxAtteinte);
        }

        if ($historique->enDeclin) {
            $phrases[] = sprintf(
                'Baisse de %.0f%% sur %d semaines par rapport à la période de référence.',
                $historique->baisseObserveePourcentage,
                $historique->dureeSemaines,
            );
        }

        if ($ecartVsPrevisionPourcentage !== null && $ecartVsPrevisionPourcentage < 0) {
            $phrases[] = sprintf('Ventes réalisées inférieures de %.0f%% à la prévision émise.', abs($ecartVsPrevisionPourcentage));
        }

        if ($phrases === []) {
            $phrases[] = sprintf('Sous-performance détectée pour %s (%s).', $libelle, $situation->label());
        }

        return implode(' ', $phrases);
    }
}
