<?php

namespace App\Services\Narrative\Clients;

use App\Services\Narrative\Contracts\LlmClient;
use App\Services\Narrative\Contracts\LlmResponse;
use App\Services\Narrative\Exceptions\LlmIndisponibleException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * App\Services\Narrative\Contracts\LlmClient implementation against
 * Anthropic's Messages API. Never called directly by anything outside
 * App\Services\Narrative — App\Services\Narrative\NarrativeService is the
 * only consumer, and it always has a gabarit fallback ready (see that
 * class), so a slow or failing Anthropic account never makes the app
 * unusable.
 */
final class AnthropicClient implements LlmClient
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    private const VERSION_API = '2023-06-01';

    private const TIMEOUT_SECONDES = 8;

    /**
     * Narrations are 1-5 short French sentences (see PromptBuilder) — this
     * caps runaway generation cost/latency, not narration quality.
     */
    private const MAX_TOKENS_SORTIE = 300;

    public function generer(string $systemPrompt, string $userPrompt): LlmResponse
    {
        $cleApi = (string) config('services.anthropic.api_key');

        if ($cleApi === '') {
            throw new LlmIndisponibleException('Aucune clé ANTHROPIC_API_KEY configurée.');
        }

        try {
            $reponse = Http::withHeaders([
                'x-api-key' => $cleApi,
                'anthropic-version' => self::VERSION_API,
            ])
                ->timeout(self::TIMEOUT_SECONDES)
                ->post(self::ENDPOINT, [
                    'model' => (string) config('services.anthropic.model'),
                    'max_tokens' => self::MAX_TOKENS_SORTIE,
                    'system' => $systemPrompt,
                    'messages' => [
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);
        } catch (Throwable $e) {
            throw new LlmIndisponibleException('Appel à l\'API Anthropic impossible : '.$e->getMessage(), previous: $e);
        }

        if ($reponse->failed()) {
            throw new LlmIndisponibleException('L\'API Anthropic a répondu avec le statut '.$reponse->status());
        }

        $corps = $reponse->json() ?? [];

        $blocTexte = collect($corps['content'] ?? [])->firstWhere('type', 'text');

        return new LlmResponse(
            texte: (string) ($blocTexte['text'] ?? ''),
            tokensEntree: (int) ($corps['usage']['input_tokens'] ?? 0),
            tokensSortie: (int) ($corps['usage']['output_tokens'] ?? 0),
        );
    }
}
