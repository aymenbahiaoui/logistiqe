<?php

namespace App\Services\Logistics\Results;

use App\Services\Logistics\Confidence;

final readonly class ReorderPointResult
{
    public function __construct(
        public float $pointDeCommande,
        public float $stockSecurite,
        public Confidence $confidence,
        public string $explication,
    ) {}
}
