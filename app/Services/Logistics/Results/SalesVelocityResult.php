<?php

namespace App\Services\Logistics\Results;

use App\Services\Logistics\Confidence;

/**
 * perDay7 / perDay30 / perDay90 are null when there hasn't been enough
 * calendar time since the product's first recorded sale to even attempt that
 * window (distinct from a window that was computed and legitimately came out
 * to 0.0). vitesseRetenue is the single recency-weighted figure meant for
 * downstream use (stock coverage, reorder point, ...).
 */
final readonly class SalesVelocityResult
{
    public function __construct(
        public ?float $perDay7,
        public ?float $perDay30,
        public ?float $perDay90,
        public float $vitesseRetenue,
        public Confidence $confidence,
        public string $explication,
    ) {}
}
