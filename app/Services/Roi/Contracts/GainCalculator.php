<?php

namespace App\Services\Roi\Contracts;

use App\Services\Roi\Results\GainCalcule;
use Carbon\CarbonImmutable;

/**
 * One calculator per App\Enums\TypeGainRoi case (business plan §15).
 * Implementations are Eloquent-aware orchestrators (like
 * App\Services\Geographie\GeographieAnalysisService), not pure calculators —
 * each genuinely needs to join across several existing tables, so the usual
 * "pure calculator + orchestrator" split would only add an artificial layer
 * here.
 */
interface GainCalculator
{
    /**
     * @return list<GainCalcule> every gain this calculator attributes to the
     *     platform for this company as of $dateReference. Empty when none
     *     qualify — never guessed, per the feature's HONNÊTETÉ rule.
     */
    public function calculer(int $companyId, CarbonImmutable $dateReference): array;
}
