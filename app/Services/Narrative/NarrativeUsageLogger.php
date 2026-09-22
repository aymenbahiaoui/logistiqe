<?php

namespace App\Services\Narrative;

use App\Models\NarrativeUsageLog;

/**
 * Writes one append-only App\Models\NarrativeUsageLog row per
 * NarrativeService generation attempt (success, LLM failure, or a
 * deliberate skip because the LLM is disabled) — the "journalisation des
 * coûts par société" ledger required by Prompt 15. Never written on a cache
 * hit: a cached narration cost nothing the second time, so it isn't logged
 * again (see NarrativeService).
 */
final class NarrativeUsageLogger
{
    public function journaliser(
        int $companyId,
        string $agent,
        string $modele,
        ?int $tokensEntree,
        ?int $tokensSortie,
        ?int $coutEstimeCentimes,
        bool $succes,
    ): void {
        NarrativeUsageLog::create([
            'company_id' => $companyId,
            'agent' => $agent,
            'modele' => $modele,
            'tokens_entree' => $tokensEntree,
            'tokens_sortie' => $tokensSortie,
            'cout_estime_centimes' => $coutEstimeCentimes,
            'succes' => $succes,
        ]);
    }
}
