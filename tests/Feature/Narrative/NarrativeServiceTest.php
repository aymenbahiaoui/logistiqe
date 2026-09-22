<?php

namespace Tests\Feature\Narrative;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\NarrativeUsageLog;
use App\Services\Narrative\Contracts\LlmClient;
use App\Services\Narrative\Contracts\LlmResponse;
use App\Services\Narrative\Exceptions\LlmIndisponibleException;
use App\Services\Narrative\NarrativeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Mockery;
use Tests\TestCase;

class NarrativeServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.anthropic.enabled', true);
        Config::set('services.anthropic.api_key', 'test-key');
        Config::set('services.anthropic.model', 'claude-sonnet-5');
    }

    public function test_uses_the_llm_text_and_logs_a_successful_attempt(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Business]);

        $client = Mockery::mock(LlmClient::class);
        $client->shouldReceive('generer')->once()->andReturn(
            new LlmResponse(texte: 'Texte reformulé par le LLM.', tokensEntree: 120, tokensSortie: 40),
        );
        $this->app->instance(LlmClient::class, $client);

        $texte = app(NarrativeService::class)->raconter(
            $company->id,
            'executif',
            ['fait' => 'valeur'],
            fn () => 'Texte gabarit.',
        );

        $this->assertSame('Texte reformulé par le LLM.', $texte);
        $this->assertDatabaseHas('narrative_usage_logs', [
            'company_id' => $company->id,
            'agent' => 'executif',
            'tokens_entree' => 120,
            'tokens_sortie' => 40,
            'succes' => true,
        ]);
    }

    public function test_falls_back_to_the_gabarit_generator_when_the_llm_call_fails(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Business]);

        $client = Mockery::mock(LlmClient::class);
        $client->shouldReceive('generer')->once()->andThrow(new LlmIndisponibleException('Timeout'));
        $this->app->instance(LlmClient::class, $client);

        $texte = app(NarrativeService::class)->raconter(
            $company->id,
            'executif',
            ['fait' => 'valeur'],
            fn () => 'Texte gabarit.',
        );

        $this->assertSame('Texte gabarit.', $texte);
        $this->assertDatabaseHas('narrative_usage_logs', [
            'company_id' => $company->id,
            'agent' => 'executif',
            'succes' => false,
        ]);
    }

    public function test_falls_back_without_any_network_call_when_the_llm_is_disabled(): void
    {
        Config::set('services.anthropic.enabled', false);
        $company = Company::factory()->create(['plan' => Plan::Business]);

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

    public function test_a_second_call_with_identical_facts_is_served_from_cache_without_a_second_llm_call(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Business]);

        $client = Mockery::mock(LlmClient::class);
        $client->shouldReceive('generer')->once()->andReturn(
            new LlmResponse(texte: 'Texte reformulé par le LLM.', tokensEntree: 100, tokensSortie: 30),
        );
        $this->app->instance(LlmClient::class, $client);

        $service = app(NarrativeService::class);

        $premier = $service->raconter($company->id, 'executif', ['fait' => 'valeur'], fn () => 'Texte gabarit.');
        $second = $service->raconter($company->id, 'executif', ['fait' => 'valeur'], fn () => 'Texte gabarit.');

        $this->assertSame($premier, $second);
        $this->assertSame(1, NarrativeUsageLog::where('company_id', $company->id)->count());
    }

    public function test_different_facts_produce_different_cache_entries(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Business]);

        $client = Mockery::mock(LlmClient::class);
        $client->shouldReceive('generer')->twice()->andReturn(
            new LlmResponse(texte: 'Premier texte.', tokensEntree: 10, tokensSortie: 10),
            new LlmResponse(texte: 'Second texte.', tokensEntree: 10, tokensSortie: 10),
        );
        $this->app->instance(LlmClient::class, $client);

        $service = app(NarrativeService::class);

        $premier = $service->raconter($company->id, 'executif', ['fait' => 'A'], fn () => 'Texte gabarit.');
        $second = $service->raconter($company->id, 'executif', ['fait' => 'B'], fn () => 'Texte gabarit.');

        $this->assertNotSame($premier, $second);
    }
}
