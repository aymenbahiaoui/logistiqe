<?php

namespace App\Services\Geographie\Results;

/**
 * Whole-company output of App\Services\Geographie\ZoneAnalyzer::analyser().
 *
 * `indiceHerfindahlHirschman` uses the standard economics 0–10 000 scale
 * (sum of each zone's market-share PERCENTAGE squared — a single zone at
 * 100% scores 10 000, N equal zones score 10 000/N), not a normalized 0–1
 * fraction, since that's the conventional, recognizable scale for this
 * index. `zoneEnDependance` is non-null only when a zone's own share
 * clears `company_settings.seuil_concentration_zone_pourcentage`.
 */
final readonly class ZoneAnalysisResult
{
    /**
     * @param  list<ZoneResult>  $zones  Sorted by caActuel descending.
     */
    public function __construct(
        public array $zones,
        public float $caTotal,
        public float $indiceHerfindahlHirschman,
        public ?ZoneResult $zonePrincipale,
        public ?ZoneResult $zoneEnDependance,
    ) {}
}
