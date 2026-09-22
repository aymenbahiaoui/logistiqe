<?php

namespace App\Services\Forecasting\Results;

use App\Services\Logistics\Confidence;

/**
 * Aggregate reliability of the forecasting engine over a set of evaluated
 * App\Models\ForecastSnapshot rows (see EcartAnalyzer::fiabilite()).
 *
 * `mape` (Mean Absolute Percentage Error) is the average of the ABSOLUTE
 * value of each snapshot's signed ecart_pourcentage — "on average, how far
 * off was the prevision, regardless of direction". Lower is better.
 *
 * `biais` is the average of the SIGNED ecart_pourcentage — "does the engine
 * systematically over- or under-predict". Positive means realized sales
 * consistently came in ABOVE what was predicted (under-forecasting),
 * negative means consistently below (over-forecasting). Near zero means no
 * systematic tendency either way, even if individual errors (mape) are large.
 *
 * Both are null when `nombreEvaluations` is 0 — never a silent 0.0, which
 * would misleadingly read as "perfectly reliable".
 */
final readonly class FiabiliteResult
{
    public function __construct(
        public ?float $mape,
        public ?float $biais,
        public int $nombreEvaluations,
        public Confidence $confiance,
        public string $explication,
    ) {}
}
