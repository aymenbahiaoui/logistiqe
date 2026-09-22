<?php

namespace App\Services\Logistics\Results;

use App\Services\Logistics\Confidence;

/**
 * tauxRotation is null when the average stock value for the product is 0
 * (rotation is undefined, not infinite) — the ABC classification is still
 * computed independently from chiffre d'affaires alone in that case.
 *
 * classeABC is one of 'A', 'B', 'C' (kept as a plain string rather than a
 * dedicated enum since it's a single-letter classification code with no
 * behaviour of its own).
 */
final readonly class RotationResult
{
    public function __construct(
        public ?float $tauxRotation,
        public string $classeABC,
        public float $contributionCaPourcentage,
        public Confidence $confidence,
        public string $explication,
    ) {}
}
