<?php

namespace App\Services\Geographie\Results;

use App\Enums\DynamiqueZone;
use App\Services\Commercial\Results\CustomerChurnResult;
use App\Services\Logistics\Confidence;

/**
 * One zone's full analysis for one period — App\Services\Geographie\ZoneAnalyzer.
 *
 * `variationVsPeriodePrecedentePourcentage`/`variationVsAnneePrecedentePourcentage`
 * are null exactly when there's nothing meaningful to divide by (negligible
 * or unavailable comparison point) — never a silently-wrong number, per the
 * same convention already established by App\Services\Forecasting\EcartAnalyzer.
 */
final readonly class ZoneResult
{
    public function __construct(
        public string $zone,
        public float $caActuel,
        public int $nombreCommandes,
        public int $clientsActifs,
        public float $panierMoyenDh,
        public float $partDuCaPourcentage,
        public DynamiqueZone $dynamique,
        public ?float $variationVsPeriodePrecedentePourcentage,
        public ?float $variationVsAnneePrecedentePourcentage,
        public bool $sousExploitee,
        public int $nombreLivraisons,
        public ?float $tauxRemplissageMoyenPourcentage,
        public CustomerChurnResult $attrition,
        public Confidence $confiance,
        public string $explication,
    ) {}
}
