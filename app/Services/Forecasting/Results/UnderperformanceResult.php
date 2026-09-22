<?php

namespace App\Services\Forecasting\Results;

use App\Services\Logistics\Confidence;

/**
 * dureeSemaines is 0 when enDeclin is false, and equals the company's
 * configured seuilBaisseDureeSemaines() when enDeclin is true — that many
 * consecutive recent weeks were each found below the baseline threshold
 * (see UnderperformanceDetector).
 */
final readonly class UnderperformanceResult
{
    public function __construct(
        public bool $enDeclin,
        public int $dureeSemaines,
        public float $baisseObserveePourcentage,
        public string $explication,
        public Confidence $confidence,
    ) {}
}
