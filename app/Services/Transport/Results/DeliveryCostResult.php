<?php

namespace App\Services\Transport\Results;

/**
 * Estimated cost of one delivery run, produced by
 * App\Services\Transport\DeliveryCostCalculator.
 *
 * `distanceKm`/`coutDh` are null together with `raisonIndisponible` set
 * whenever the estimate isn't honest to compute — missing GPS coordinates
 * on a stop, or no `cout_par_km_dh` configured on the vehicle — per
 * CLAUDE.md's rule against fabricating data. `distanceKm` can be known
 * (0.0 or more) while `coutDh` is still null, when only the per-km rate is
 * missing.
 */
final readonly class DeliveryCostResult
{
    public function __construct(
        public ?float $distanceKm,
        public ?float $coutDh,
        public ?string $raisonIndisponible,
    ) {}
}
