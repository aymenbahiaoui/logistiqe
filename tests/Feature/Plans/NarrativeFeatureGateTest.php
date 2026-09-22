<?php

namespace Tests\Feature\Plans;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\NarrativeUsageLog;
use App\Services\Narrative\Contracts\LlmClient;
use App\Services\Narrative\Contracts\LlmResponse;
use App\Services\Narrative\NarrativeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Mockery;
use Tests\TestCase;

/**
 * Prompt 16 — the LLM narrative layer (Prompt 15) is itself gated: an
 * Essential-tier company never reaches the LLM at all (RecommandationsIa
 * isn't in its Plan::fonctionnalites()), and a Business/Advanced company
 * that has used up its monthly allowance falls back the same way a
 * disabled/failing LLM would (see App\Services\Narrative\NarrativeService).
 */
class NarrativeFeatureGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.anthropic.enabled', true);
        Config::set('services.anthropic.api_key', 'test-key');
        Config::set('services.anthropic.model', 'claude-sonnet-5');
    }

    public function test_essential_plan_never_reaches_the_llm(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);

        $client = Mockery::mock(LlmClient::class);
        $client->shouldNotReceive('generer');
        $this->app->instance(LlmClient::class, $client);

        $texte = app(NarrativeService::class)->raconter(
            $company->id,
            'executif',
            ['fait' => 'valeur'],
            fn () => 'Texte gabarit.',
        );

        $this->assertSame('Texte gabarit.', $texte);
        $this->assertSame(0, NarrativeUsageLog::where('company_id', $company->id)->count());
    }

    public function test_business_plan_can_reach_the_llm(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Business]);

        $client = Mockery::mock(LlmClient::class);
        $client->shouldReceive('generer')->once()->andReturn(
            new LlmResponse(texte: 'Texte LLM.', tokensEntree: 10, tokensSortie: 10),
        );
        $this->app->instance(LlmClient::class, $client);

        $texte = app(NarrativeService::class)->raconter(
            $company->id,
            'executif',
            ['fait' => 'valeur'],
            fn () => 'Texte gabarit.',
        );

        $this->assertSame('Texte LLM.', $texte);
    }

    public function test_falls_back_once_the_monthly_ai_quota_is_reached(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Business]);

        // Plan::Business::limiteAppelsIaParMois() is 500 — seed exactly that
        // many successful rows this month so the quota reads as reached.
        NarrativeUsageLog::factory()->count(500)->create([
            'company_id' => $company->id,
            'succes' => true,
        ]);

        $client = Mockery::mock(LlmClient::class);
        $client->shouldNotReceive('generer');
        $this->app->instance(LlmClient::class, $client);

        $texte = app(NarrativeService::class)->raconter(
            $company->id,
            'executif',
            ['fait' => 'valeur'],
            fn () => 'Texte gabarit.',
        );

        $this->assertSame('Texte gabarit.', $texte);
    }

    public function test_ai_calls_from_a_previous_month_do_not_count_toward_this_months_quota(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Business]);

        NarrativeUsageLog::factory()->count(500)->create([
            'company_id' => $company->id,
            'succes' => true,
            'created_at' => now()->subMonth(),
            'updated_at' => now()->subMonth(),
        ]);

        $client = Mockery::mock(LlmClient::class);
        $client->shouldReceive('generer')->once()->andReturn(
            new LlmResponse(texte: 'Texte LLM.', tokensEntree: 10, tokensSortie: 10),
        );
        $this->app->instance(LlmClient::class, $client);

        $texte = app(NarrativeService::class)->raconter(
            $company->id,
            'executif',
            ['fait' => 'valeur'],
            fn () => 'Texte gabarit.',
        );

        $this->assertSame('Texte LLM.', $texte);
    }
}
