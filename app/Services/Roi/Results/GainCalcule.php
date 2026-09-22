<?php

namespace App\Services\Roi\Results;

use App\Enums\TypeGainRoi;
use App\Services\Logistics\Confidence;
use Carbon\CarbonImmutable;

/**
 * One gain a calculator (App\Services\Roi\Contracts\GainCalculator) has
 * decided to attribute to the platform — the command that runs the
 * calculators (App\Console\Commands\CalculateRoiCommand) turns each of
 * these into one App\Models\RoiGain row via updateOrCreate on
 * (company_id, type, source_type, source_id), so replaying the same
 * calculator never creates a duplicate.
 */
final readonly class GainCalcule
{
    public function __construct(
        public TypeGainRoi $type,
        public string $sourceType,
        public int $sourceId,
        public float $montantDh,
        public string $methode,
        public array $donneesCalcul,
        public Confidence $confiance,
        public CarbonImmutable $periode,
    ) {}
}
