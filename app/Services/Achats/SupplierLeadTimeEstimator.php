<?php

namespace App\Services\Achats;

use DateTimeImmutable;

/**
 * Computes the "délai réellement constaté" (actually-observed lead time): the
 * average number of days between `date_commande` and `date_reception_reelle`
 * across a supplier's recent COMPLETED orders — deliberately distinct from
 * App\Services\Logistics\SupplierReliabilityScorer's `ecartMoyenJours`, which
 * measures the gap versus the *promised* date, not the full order-to-door
 * duration. This is the "boucle fermée" figure fed into
 * App\Services\Logistics\ReorderPointCalculator's `delaiFournisseurJours`
 * parameter in place of the raw static `Supplier.delai_annonce_jours`, when
 * enough history exists.
 *
 * Pure PHP, no Eloquent — callers (App\Console\Commands\RunForecastCommand,
 * App\Jobs\RecalculateStockClassification,
 * App\Http\Controllers\SupplierController) assemble the input array, same
 * split already used throughout App\Services\Logistics /
 * App\Services\Forecasting.
 *
 * SEUIL_ECHANTILLON_FIABLE mirrors (intentionally the same value, not a
 * shared constant — this class lives outside App\Services\Logistics and its
 * calculators are explicitly not to be modified for this task)
 * App\Services\Logistics\SupplierReliabilityScorer::SEUIL_ECHANTILLON_FIABLE:
 * below this many completed orders, the observed average is too thin to
 * trust over the supplier's own announced figure, so callers should fall
 * back to `delai_annonce_jours` instead (this class returns null rather than
 * silently guessing).
 */
final class SupplierLeadTimeEstimator
{
    public const SEUIL_ECHANTILLON_FIABLE = 5;

    /**
     * @param  array<array{dateCommande: DateTimeImmutable, dateReceptionReelle: ?DateTimeImmutable}>  $commandes
     * @return float|null Average days from commande to reception, or null when fewer than SEUIL_ECHANTILLON_FIABLE completed orders exist.
     */
    public function estimer(array $commandes): ?float
    {
        $completes = array_values(array_filter(
            $commandes,
            static fn (array $c): bool => $c['dateReceptionReelle'] !== null,
        ));

        if (count($completes) < self::SEUIL_ECHANTILLON_FIABLE) {
            return null;
        }

        $totalJours = 0;

        foreach ($completes as $commande) {
            $dateCommande = $commande['dateCommande']->setTime(0, 0, 0);
            $dateReception = $commande['dateReceptionReelle']->setTime(0, 0, 0);

            $totalJours += (int) $dateCommande->diff($dateReception)->days;
        }

        return $totalJours / count($completes);
    }
}
