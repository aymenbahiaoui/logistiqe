<?php

namespace App\Services\Geographie;

use App\Services\Commercial\Results\CustomerChurnResult;

/**
 * One zone's already-aggregated raw numbers, as plain values —
 * App\Services\Geographie\ZoneAnalyzer stays pure PHP; all the SQL
 * aggregation that produces this lives in
 * App\Services\Geographie\GeographieAnalysisService.
 */
final readonly class ZoneDataInput
{
    public function __construct(
        public string $zone,
        public float $caActuel,
        public float $caPrecedent,
        public ?float $caAnneePrecedente,
        public int $nombreCommandes,
        public int $clientsActifs,
        public int $nombreLivraisons,
        public ?float $tauxRemplissageMoyen,
        public CustomerChurnResult $attrition,
        public int $joursHistoriqueDisponible,
    ) {}
}
