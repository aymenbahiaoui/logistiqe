<?php

namespace App\Services\Narrative;

/**
 * Turns a token count into an estimated cost in centimes, from the per
 * -million-token prices in `config('services.anthropic')`. Both prices are
 * `null` unless explicitly set in `.env` — rather than hardcode a published
 * rate that will silently go stale as Anthropic's pricing changes, an
 * unconfigured price simply means `cout_estime_centimes` stays null on
 * App\Models\NarrativeUsageLog: the call count and token totals (never
 * estimated, always real) remain the primary, always-accurate billing
 * signal per Prompt 15.
 */
final class CoutEstimator
{
    public function estimer(int $tokensEntree, int $tokensSortie): ?int
    {
        $prixEntree = config('services.anthropic.prix_entree_par_million_centimes');
        $prixSortie = config('services.anthropic.prix_sortie_par_million_centimes');

        if ($prixEntree === null || $prixSortie === null) {
            return null;
        }

        $cout = ($tokensEntree / 1_000_000) * (float) $prixEntree
            + ($tokensSortie / 1_000_000) * (float) $prixSortie;

        return (int) round($cout);
    }
}
