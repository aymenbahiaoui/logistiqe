<?php

namespace App\Services\Forecasting\Results;

use App\Services\Logistics\Confidence;
use DateTimeImmutable;

/**
 * risqueDetecte is false whenever coverage couldn't be computed at all (no
 * recent sales velocity to divide stock by — see StockCoverageResult) or the
 * estimated stockout is further away than the 90-day window this feature
 * cares about (see StockoutRiskComposer::HORIZON_ALERTE_JOURS). In both
 * "false" cases the other fields are null, except explication which always
 * carries a real (if neutral) French sentence.
 */
final readonly class StockoutRiskResult
{
    public function __construct(
        public bool $risqueDetecte,
        public ?int $joursAvantRupture,
        public ?float $quantiteRecommandee,
        public ?DateTimeImmutable $dateRuptureEstimee,
        public string $explication,
        public Confidence $confidence,
    ) {}
}
