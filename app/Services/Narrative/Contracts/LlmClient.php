<?php

namespace App\Services\Narrative\Contracts;

use App\Services\Narrative\Exceptions\LlmIndisponibleException;

/**
 * One provider-agnostic entry point onto whichever LLM backs the narrative
 * layer (Prompt 15 picked the Anthropic API — see
 * App\Services\Narrative\Clients\AnthropicClient, bound in
 * AppServiceProvider). App\Services\Narrative\NarrativeService depends on
 * this interface only, never on a concrete client.
 */
interface LlmClient
{
    /**
     * @throws LlmIndisponibleException on any network failure, timeout, or
     *         non-success HTTP response — NarrativeService treats this as
     *         "fall back to the gabarit generator", never as a fatal error.
     */
    public function generer(string $systemPrompt, string $userPrompt): LlmResponse;
}
