<?php

namespace App\Services\Transport;

use App\Services\Transport\Results\DeliveryCostResult;
use App\Services\Transport\Support\HaversineDistanceCalculator;

/**
 * "Coût de livraison" — pure calculator estimating the cost of ONE delivery
 * run: the sum of the haversine distance between its stops, IN THE ROUTE'S
 * ACTUAL ORDER (as already sequenced by App\Services\Transport\
 * DeliveryPlanner or manually reordered — see DeliveryController::monter/
 * descendre), multiplied by the vehicle's `cout_par_km_dh` rate.
 *
 * This is deliberately a straight-line (as-the-crow-flies) estimate, not a
 * real road-network distance — there is no routing API in this codebase
 * (see App\Services\Transport\DeliveryPlanner's docblock: "zero external
 * HTTP calls, zero paid mapping dependency") and none is added here. It is
 * disclosed as an estimate everywhere it is surfaced (see
 * App\Http\Controllers\DeliveryController), never presented as an exact
 * figure.
 *
 * No depot/origin coordinates exist anywhere in the schema (`StorageZone`
 * has none — same constraint already documented on DeliveryPlanner), so the
 * distance covers only the customer-to-customer legs of the route, not the
 * depot-to-first-stop or last-stop-to-depot legs. This under-estimates the
 * true round trip; documented here rather than silently presented as the
 * whole cost.
 *
 * Never fabricates a number: any missing GPS coordinate on a stop, or a
 * missing per-km rate on the vehicle, makes the corresponding result field
 * null with an explanatory `raisonIndisponible` (see DeliveryCostResult).
 */
final class DeliveryCostCalculator
{
    public function __construct(
        private readonly HaversineDistanceCalculator $haversine = new HaversineDistanceCalculator,
    ) {}

    /**
     * @param  list<array{latitude: ?float, longitude: ?float}>  $stops  in the delivery's actual order
     */
    public function calculer(array $stops, ?float $coutParKmDh): DeliveryCostResult
    {
        if (count($stops) < 2) {
            if ($coutParKmDh === null) {
                return new DeliveryCostResult(0.0, null, 'Coût au kilomètre non renseigné pour ce véhicule.');
            }

            return new DeliveryCostResult(0.0, 0.0, null);
        }

        foreach ($stops as $stop) {
            if ($stop['latitude'] === null || $stop['longitude'] === null) {
                return new DeliveryCostResult(null, null, 'Coordonnées GPS manquantes pour au moins un arrêt de cette tournée.');
            }
        }

        $distanceTotale = 0.0;

        for ($i = 1; $i < count($stops); $i++) {
            $distanceTotale += $this->haversine->calculer(
                (float) $stops[$i - 1]['latitude'],
                (float) $stops[$i - 1]['longitude'],
                (float) $stops[$i]['latitude'],
                (float) $stops[$i]['longitude'],
            );
        }

        if ($coutParKmDh === null) {
            return new DeliveryCostResult($distanceTotale, null, 'Coût au kilomètre non renseigné pour ce véhicule.');
        }

        return new DeliveryCostResult($distanceTotale, $distanceTotale * $coutParKmDh, null);
    }
}
