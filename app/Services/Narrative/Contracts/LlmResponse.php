<?php

namespace App\Services\Narrative\Contracts;

/**
 * Raw result of one successful LLM call — see App\Services\Narrative\NarrativeService
 * for how `texte` gets validated (empty text is treated as a failure, same as
 * a thrown LlmIndisponibleException) and how the token counts feed
 * App\Services\Narrative\NarrativeUsageLogger.
 */
final readonly class LlmResponse
{
    public function __construct(
        public string $texte,
        public int $tokensEntree,
        public int $tokensSortie,
    ) {}
}
