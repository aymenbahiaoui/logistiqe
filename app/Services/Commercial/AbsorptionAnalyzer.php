<?php

namespace App\Services\Commercial;

use App\Services\Commercial\Results\AbsorptionResult;

/**
 * "Absorption" (business plan §5, Phase 2 §5) — pure calculator judging
 * whether a declining scope's (product/gamme/marque) lost volume is largely
 * explained by GROWTH elsewhere in the portfolio, e.g. customers switching
 * to a similar reference rather than buying less overall. This is never a
 * substitute for the sous-performance detection itself (see
 * App\Services\Commercial\SousPerformanceAnalyzer) — it's an honesty
 * annotation added alongside it, so a manager isn't chasing a "decline"
 * that's really an internal shift.
 *
 * Inputs are plain deltas (recent period minus prior period, same window
 * both sides), assembled by the caller (App\Console\Commands\
 * AnalyzeSalesUnderperformanceCommand) from data it already has — this class
 * has zero Eloquent/date logic of its own.
 *
 * `variationSiblingsPositive` must already be the SUM OF ONLY THE POSITIVE
 * sibling deltas (growth, never net across siblings): the question being
 * answered is "how much of my loss shows up as someone else's gain", not
 * "did the group as a whole grow or shrink" — a sibling that ALSO declined
 * must never cancel out another sibling's genuine growth in this specific
 * comparison.
 */
final class AbsorptionAnalyzer
{
    public function analyser(float $variationEntite, float $variationSiblingsPositive, float $seuilAbsorptionPourcentage): AbsorptionResult
    {
        if ($variationEntite >= 0.0 || $variationSiblingsPositive <= 0.0) {
            return new AbsorptionResult(absorbee: false, pourcentage: null);
        }

        $pourcentage = min(100.0, ($variationSiblingsPositive / abs($variationEntite)) * 100.0);

        return new AbsorptionResult(
            absorbee: $pourcentage >= $seuilAbsorptionPourcentage,
            pourcentage: $pourcentage,
        );
    }
}
