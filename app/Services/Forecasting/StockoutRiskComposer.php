<?php

namespace App\Services\Forecasting;

use App\Services\Forecasting\Results\ForecastResult;
use App\Services\Forecasting\Results\StockoutRiskResult;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Services\Logistics\Confidence;
use App\Services\Logistics\Results\ReorderPointResult;
use App\Services\Logistics\Results\StockCoverageResult;
use DateTimeImmutable;

/**
 * Composes the stockout-risk French message from already-computed
 * App\Services\Logistics results (reused via composition, never
 * re-implemented here) plus a demand forecast:
 *
 * - StockCoverageResult (from StockCoverageCalculator, itself built on
 *   SalesVelocityCalculator) tells us how many days of stock are left at
 *   the current sales pace.
 * - ReorderPointResult (from ReorderPointCalculator) tells us what stock
 *   level should be maintained (point de commande), from which the
 *   recommended order quantity is derived: max(0, pointDeCommande -
 *   stockDisponible), i.e. "how much to order to get back up to a safe
 *   level".
 * - ForecastResult (from DemandForecaster, the 90-day horizon) is folded
 *   into the confidence calculation only: this message is about a stock
 *   position derived from recent sales velocity, not from the multi-day
 *   forecast total, but its confidence should never look more certain
 *   than the demand forecast backing "ventes prévisionnelles" in the
 *   message text.
 *
 * A risk is only surfaced within HORIZON_ALERTE_JOURS (90 days) — anything
 * further out isn't urgent enough for this feature's alerting purpose.
 */
final class StockoutRiskComposer
{
    private const HORIZON_ALERTE_JOURS = 90;

    public function composer(
        float $stockDisponible,
        StockCoverageResult $couverture,
        ReorderPointResult $pointDeCommande,
        ForecastResult $previsionDemande,
        DateTimeImmutable $dateReference = new DateTimeImmutable(),
    ): StockoutRiskResult {
        if ($couverture->joursDeCouverture === null) {
            return new StockoutRiskResult(
                risqueDetecte: false,
                joursAvantRupture: null,
                quantiteRecommandee: null,
                dateRuptureEstimee: null,
                explication: 'Le risque de rupture ne peut pas être évalué : la couverture de stock n\'a pas '.
                    'pu être calculée (aucune vente récente enregistrée).',
                confidence: Confidence::Faible,
            );
        }

        $joursAvantRupture = (int) floor($couverture->joursDeCouverture);

        if ($joursAvantRupture > self::HORIZON_ALERTE_JOURS) {
            return new StockoutRiskResult(
                risqueDetecte: false,
                joursAvantRupture: $joursAvantRupture,
                quantiteRecommandee: null,
                dateRuptureEstimee: null,
                explication: sprintf(
                    'Aucun risque de rupture imminent : la couverture de stock actuelle (%d jours) dépasse '.
                        'l\'horizon de surveillance de %d jours.',
                    $joursAvantRupture,
                    self::HORIZON_ALERTE_JOURS,
                ),
                confidence: Confidence::laPlusFaible($couverture->confidence, $pointDeCommande->confidence, $previsionDemande->confiance),
            );
        }

        $quantiteRecommandee = max(0.0, $pointDeCommande->pointDeCommande - $stockDisponible);
        $dateRupture = $dateReference->modify("+{$joursAvantRupture} days");

        $explication = sprintf(
            'Risque de rupture dans %d jours. Stock actuel insuffisant par rapport aux ventes prévisionnelles. '.
                'Commande recommandée : %s unités avant le %s.',
            $joursAvantRupture,
            number_format($quantiteRecommandee, 0, ',', ' '),
            FrenchDateFormatter::jourMois($dateRupture),
        );

        return new StockoutRiskResult(
            risqueDetecte: true,
            joursAvantRupture: $joursAvantRupture,
            quantiteRecommandee: $quantiteRecommandee,
            dateRuptureEstimee: $dateRupture,
            explication: $explication,
            confidence: Confidence::laPlusFaible($couverture->confidence, $pointDeCommande->confidence, $previsionDemande->confiance),
        );
    }
}
