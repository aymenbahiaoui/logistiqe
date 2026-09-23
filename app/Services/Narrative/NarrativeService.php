<?php

namespace App\Services\Narrative;

use App\Enums\Feature;
use App\Models\Company;
use App\Services\Narrative\Contracts\LlmClient;
use App\Services\Narrative\Exceptions\LlmIndisponibleException;
use App\Services\Plans\FeatureGate;
use App\Services\Plans\QuotaTracker;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Single entry point for every agent that wants an LLM-reformulated French
 * narrative on top of its own already-computed facts (Prompt 15 — "couche
 * IA narrative"). First real caller: App\Services\Executive\ExecutiveSummaryService.
 *
 * ## The non-negotiable contract
 *
 * `$faits` must be plain, already-computed data (numbers, labels, already
 * -decided recommendations) — never free text from a previous LLM call, and
 * PromptBuilder's system prompt explicitly forbids the model from inventing
 * or recalculating anything. The LLM only rephrases/prioritises/explains.
 *
 * ## The app must never depend on the LLM
 *
 * `$repliGabarit` is a required, eagerly-available closure producing a
 * correct French sentence from the SAME facts by template (e.g.
 * App\Services\Executive\NarrativeComposer for the executive agent). It
 * runs whenever the LLM is disabled (`services.anthropic.enabled` false, or
 * no API key configured), errors, times out, or returns empty text — this
 * class never lets an LLM failure surface as an application error.
 *
 * ## Caching
 *
 * Keyed by (company, agent, sha256 of the facts) so the exact same
 * situation is never paid for twice. A cache hit is served with zero LLM
 * calls and is therefore never logged to `narrative_usage_logs` — only a
 * genuine generation attempt (success, failure, or disabled-skip) is.
 */
final class NarrativeService
{
    private const CACHE_TTL_HEURES = 24;

    public function __construct(
        private readonly LlmClient $client,
        private readonly PromptBuilder $promptBuilder,
        private readonly NarrativeUsageLogger $usageLogger,
        private readonly CoutEstimator $coutEstimator,
        private readonly FeatureGate $featureGate,
        private readonly QuotaTracker $quotaTracker,
    ) {}

    /**
     * @param  array<string, mixed>  $faits
     */
    public function raconter(int $companyId, string $agent, array $faits, Closure $repliGabarit): string
    {
        $cle = $this->cleCache($companyId, $agent, $faits);

        return Cache::remember(
            $cle,
            now()->addHours(self::CACHE_TTL_HEURES),
            fn () => $this->generer($companyId, $agent, $faits, $repliGabarit),
        );
    }

    private function generer(int $companyId, string $agent, array $faits, Closure $repliGabarit): string
    {
        // Intelligence Logistique Console (back-office éditeur, dépôt
        // séparé) — a suspended company (`companies.suspended_at`, written
        // only by the back-office) must never spend another IA call: same
        // silent gabarit fallback as a plan that doesn't include this
        // feature, no narrative_usage_logs entry either (there was never a
        // genuine attempt).
        if (Company::find($companyId)?->suspended_at !== null) {
            return $repliGabarit();
        }

        // Prompt 16 — plan tier and monthly quota gate the LLM itself, not
        // just screens: an Essential-tier company's `fonctionnalites()`
        // never includes RecommandationsIa, so it silently always gets the
        // gabarit version, exactly like the LLM being disabled. Neither
        // check is logged to narrative_usage_logs — they're not a genuine
        // call attempt (success, failure, or disabled-skip), they're "this
        // company's plan doesn't do this at all right now" / "already used
        // up this month's allowance", and QuotaTracker::appelsIaCeMois()
        // only counts `succes = true` rows anyway, so logging a block here
        // would never affect the quota either way.
        if (! $this->featureGate->autorise($companyId, Feature::RecommandationsIa)) {
            return $repliGabarit();
        }

        if ($this->quotaTracker->appelsIaCeMois($companyId)->limiteAtteinte()) {
            return $repliGabarit();
        }

        $modele = (string) config('services.anthropic.model');

        if (! config('services.anthropic.enabled', true) || (string) config('services.anthropic.api_key') === '') {
            $this->usageLogger->journaliser($companyId, $agent, $modele, null, null, null, succes: false);

            return $repliGabarit();
        }

        try {
            $reponse = $this->client->generer(
                $this->promptBuilder->systeme(),
                $this->promptBuilder->utilisateur($agent, $faits),
            );
        } catch (LlmIndisponibleException) {
            $this->usageLogger->journaliser($companyId, $agent, $modele, null, null, null, succes: false);

            return $repliGabarit();
        }

        $texte = trim($reponse->texte);

        if ($texte === '') {
            $this->usageLogger->journaliser(
                $companyId,
                $agent,
                $modele,
                $reponse->tokensEntree,
                $reponse->tokensSortie,
                null,
                succes: false,
            );

            return $repliGabarit();
        }

        $this->usageLogger->journaliser(
            $companyId,
            $agent,
            $modele,
            $reponse->tokensEntree,
            $reponse->tokensSortie,
            $this->coutEstimator->estimer($reponse->tokensEntree, $reponse->tokensSortie),
            succes: true,
        );

        return $texte;
    }

    /**
     * @param  array<string, mixed>  $faits
     */
    private function cleCache(int $companyId, string $agent, array $faits): string
    {
        return sprintf('narration:%d:%s:%s', $companyId, $agent, hash('sha256', json_encode($faits)));
    }
}
