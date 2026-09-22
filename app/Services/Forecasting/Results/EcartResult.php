<?php

namespace App\Services\Forecasting\Results;

use App\Services\Logistics\Confidence;

/**
 * Both percentages are signed: positive means the realized figure came in
 * ABOVE the comparison point (forecast, or same period last year),
 * negative means it came in below. Either is null when the corresponding
 * comparison point isn't available (no forecast on record for that period,
 * or no data 12 months earlier) — `explication` always states which case
 * applies and why, so a null percentage is never a silent, unexplained gap.
 *
 * `confiance` reflects how many of the two comparison points were actually
 * available: Elevee with both, Moyenne with exactly one, Faible with
 * neither (a pure fallback where nothing could be compared at all).
 */
final readonly class EcartResult
{
    public function __construct(
        public ?float $ecartVsPrevisionPourcentage,
        public ?float $ecartVsAnneePrecedentePourcentage,
        public Confidence $confiance,
        public string $explication,
    ) {}
}
