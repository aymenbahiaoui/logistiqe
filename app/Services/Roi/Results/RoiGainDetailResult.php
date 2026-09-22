<?php

namespace App\Services\Roi\Results;

use App\Enums\TypeGainRoi;
use App\Services\Logistics\Confidence;
use Carbon\CarbonImmutable;

final readonly class RoiGainDetailResult
{
    public function __construct(
        public int $id,
        public TypeGainRoi $type,
        public float $montantDh,
        public string $methode,
        public Confidence $confiance,
        public CarbonImmutable $periode,
        public string $sourceLibelle,
        public ?string $sourceUrl,
    ) {}
}
