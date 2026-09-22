<?php

namespace App\Services\Logistics;

use App\Services\Logistics\Results\SalesVelocityResult;
use App\Services\Logistics\Results\StockCoverageResult;

/**
 * Couverture de stock (en jours) = stock disponible / vitesse de vente
 * retenue. Composed from a plain stock quantity and a SalesVelocityResult
 * (composition rather than duplicating the velocity logic here).
 */
final class StockCoverageCalculator
{
    public function calculer(float $stockDisponible, SalesVelocityResult $vitesse): StockCoverageResult
    {
        if ($stockDisponible <= 0.0) {
            // Stock-out is a real, computable answer — not a division
            // problem — so it gets an explicit 0.0, not null.
            return new StockCoverageResult(
                joursDeCouverture: 0.0,
                confidence: $vitesse->confidence,
                explication: 'Le stock disponible est à zéro : ce produit est en rupture de stock.',
            );
        }

        if ($vitesse->vitesseRetenue <= 0.0) {
            // Never silently divide by zero / return INF or NAN: there is a
            // stock to sell but no recent sales velocity to divide it by, so
            // the coverage genuinely cannot be computed.
            return new StockCoverageResult(
                joursDeCouverture: null,
                confidence: Confidence::Faible,
                explication: sprintf(
                    'La couverture de stock ne peut pas être calculée : aucune vente récente n\'a été '.
                        'enregistrée pour ce produit, malgré un stock disponible de %s unités.',
                    number_format($stockDisponible, 2),
                ),
            );
        }

        $jours = $stockDisponible / $vitesse->vitesseRetenue;

        return new StockCoverageResult(
            joursDeCouverture: $jours,
            // Never upgrade confidence beyond what the velocity input
            // supports — coverage inherits it as-is.
            confidence: $vitesse->confidence,
            explication: sprintf(
                'Avec un stock disponible de %s unités et une vitesse de vente retenue de %s unités/jour, '.
                    'la couverture de stock est d\'environ %s jour(s).',
                number_format($stockDisponible, 2),
                number_format($vitesse->vitesseRetenue, 2),
                number_format($jours, 1),
            ),
        );
    }
}
