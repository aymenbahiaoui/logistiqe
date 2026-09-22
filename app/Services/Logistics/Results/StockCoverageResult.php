<?php

namespace App\Services\Logistics\Results;

use App\Services\Logistics\Confidence;

/**
 * joursDeCouverture is:
 *  - 0.0 (not null) when stock disponible is 0: stock-out is a real,
 *    computable answer.
 *  - null when stock disponible > 0 but the retained sales velocity is 0:
 *    coverage genuinely cannot be computed (no recent consumption to divide
 *    by), and returning a magic number (0, INF, NAN) would be misleading.
 *  - a finite float otherwise.
 */
final readonly class StockCoverageResult
{
    public function __construct(
        public ?float $joursDeCouverture,
        public Confidence $confidence,
        public string $explication,
    ) {}
}
