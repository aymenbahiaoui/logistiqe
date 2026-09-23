<?php

namespace App\Services\Transport\Support;

/**
 * Haversine great-circle distance in kilometers between two lat/long
 * points — pure PHP math, zero external HTTP calls, zero paid mapping
 * dependency. Extracted from App\Services\Transport\DeliveryPlanner (route
 * ordering) so App\Services\Transport\DeliveryCostCalculator can reuse the
 * exact same math for delivery-cost estimation, per the project's rule
 * against reimplementing math already computed elsewhere.
 */
final class HaversineDistanceCalculator
{
    private const RAYON_TERRE_KM = 6371.0;

    public function calculer(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::RAYON_TERRE_KM * $c;
    }
}
