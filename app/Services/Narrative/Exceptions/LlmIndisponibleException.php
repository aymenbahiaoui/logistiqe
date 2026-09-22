<?php

namespace App\Services\Narrative\Exceptions;

use RuntimeException;

/**
 * Thrown by any App\Services\Narrative\Contracts\LlmClient implementation on
 * network failure, timeout, or a non-success HTTP response. Always caught by
 * App\Services\Narrative\NarrativeService, never allowed to bubble up to a
 * controller — per Prompt 15's non-negotiable "the app never depends on the
 * LLM to be usable".
 */
final class LlmIndisponibleException extends RuntimeException {}
