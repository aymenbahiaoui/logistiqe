<?php

namespace App\Services\Transport;

use App\Models\Company;
use App\Models\Delivery;
use App\Services\Geographie\ZoneNormalizer;
use App\Services\Transport\Results\DeliveryCostResult;
use Illuminate\Support\Collection;

/**
 * Eloquent-aware orchestrator around the pure App\Services\Transport\
 * DeliveryCostCalculator — assembles one delivery's stops (from its
 * `DeliveryLine`s, in their already-persisted `ordre`) and its vehicle's
 * rate, then aggregates per-delivery costs into a "coût par zone" view.
 *
 * ## "Coût par zone" allocation rule (judgment call)
 *
 * A single delivery route often serves several customers, possibly in
 * different zones (see App\Services\Geographie\ZoneNormalizer for the same
 * "zone" concept already used by Agent Géographie). There is no per-leg
 * cost breakdown (only a total route distance/cost — see
 * DeliveryCostCalculator's docblock on why this is a straight-line,
 * depot-less estimate), so a delivery's total cost is split EVENLY across
 * its lines, and each line's even share is attributed to that line's own
 * zone. This is a disclosed simplification (a delivery crossing two zones
 * doesn't actually spend equal effort in each), not a precise per-zone
 * routing cost — documented here rather than silently presented as exact.
 */
final class DeliveryCostService
{
    private const HISTORIQUE_JOURS = 90;

    public function __construct(
        private readonly DeliveryCostCalculator $calculator,
        private readonly ZoneNormalizer $zoneNormalizer,
    ) {}

    public function pourTournee(Delivery $delivery): DeliveryCostResult
    {
        $delivery->loadMissing('vehicle', 'lines.customer');

        $stops = $delivery->lines
            ->sortBy('ordre')
            ->values()
            ->map(fn ($ligne): array => [
                'latitude' => $ligne->customer?->latitude !== null ? (float) $ligne->customer->latitude : null,
                'longitude' => $ligne->customer?->longitude !== null ? (float) $ligne->customer->longitude : null,
            ])
            ->all();

        $coutParKmDh = $delivery->vehicle?->cout_par_km_dh !== null ? (float) $delivery->vehicle->cout_par_km_dh : null;

        return $this->calculator->calculer($stops, $coutParKmDh);
    }

    /**
     * @return array<int, array{zone: string, coutTotalDh: float, nombreLivraisons: int, coutMoyenParLivraisonDh: float}>
     */
    public function parZone(Company $company): array
    {
        $deliveries = Delivery::where('company_id', $company->id)
            ->where('date_livraison', '>=', now()->subDays(self::HISTORIQUE_JOURS))
            ->with(['vehicle', 'lines.customer', 'lines.sale'])
            ->get();

        $parZone = [];

        foreach ($deliveries as $delivery) {
            if ($delivery->lines->isEmpty()) {
                continue;
            }

            $resultat = $this->pourTournee($delivery);

            if ($resultat->coutDh === null) {
                continue;
            }

            $coutParLigne = $resultat->coutDh / $delivery->lines->count();
            $zonesVuesPourCetteLivraison = [];

            foreach ($delivery->lines as $ligne) {
                $zone = $this->zoneNormalizer->resoudre(
                    $ligne->customer?->zone,
                    $ligne->sale?->zone,
                    $ligne->customer?->ville,
                );

                $parZone[$zone] ??= ['coutTotalDh' => 0.0, 'livraisons' => []];
                $parZone[$zone]['coutTotalDh'] += $coutParLigne;

                if (! in_array($delivery->id, $zonesVuesPourCetteLivraison, true)) {
                    $zonesVuesPourCetteLivraison[] = $delivery->id;
                }

                if (! in_array($delivery->id, $parZone[$zone]['livraisons'], true)) {
                    $parZone[$zone]['livraisons'][] = $delivery->id;
                }
            }
        }

        $resultat = Collection::make($parZone)
            ->map(fn (array $donnees, string $zone): array => [
                'zone' => $zone,
                'coutTotalDh' => round($donnees['coutTotalDh'], 2),
                'nombreLivraisons' => count($donnees['livraisons']),
                'coutMoyenParLivraisonDh' => round($donnees['coutTotalDh'] / count($donnees['livraisons']), 2),
            ])
            ->values()
            ->sortByDesc('coutTotalDh')
            ->values()
            ->all();

        return $resultat;
    }
}
