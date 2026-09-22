<?php

namespace App\Services\Commercial;

/**
 * The objectif (App\Models\SalesTarget) configured for one scope+période, as
 * plain numbers — SousPerformanceAnalyzer stays pure PHP (no Eloquent), the
 * caller resolves the target row (or absence of one) and builds this DTO.
 * Pass `null` for the whole object when no target row exists for this
 * scope+période at all (see SousPerformanceAnalyzer::analyser()'s docblock
 * on why that's never an error).
 */
final readonly class ObjectifPeriodeInput
{
    public function __construct(
        public ?float $quantiteCible,
        public ?float $montantCibleDh,
        public int $joursEcoulesDansLaPeriode,
        public int $joursTotalPeriode,
    ) {}
}
