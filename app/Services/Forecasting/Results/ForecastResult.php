<?php

namespace App\Services\Forecasting\Results;

use App\Services\Logistics\Confidence;

/**
 * Output of DemandForecaster::prevoir() for a single (cible, horizon) pair.
 *
 * `valeur` is the total demand predicted over `horizonJours` days (not a
 * daily rate) — this is what gets stored as-is in `forecasts.valeur`.
 * `coefficientSaisonnalite` is 1.0 whenever there wasn't enough calendar
 * history to attempt a year-over-year comparison (see DemandForecaster for
 * the exact threshold), so a value of exactly 1.0 does not necessarily mean
 * "no seasonal effect", it can also mean "not evaluated".
 */
final readonly class ForecastResult
{
    public function __construct(
        public int $horizonJours,
        public float $valeur,
        public string $methode,
        public Confidence $confiance,
        public string $explication,
        public float $coefficientSaisonnalite,
    ) {}
}
