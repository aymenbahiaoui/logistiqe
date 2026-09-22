<?php

namespace Tests\Feature\Narrative;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\Product;
use App\Services\Executive\ExecutiveSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/**
 * End-to-end confirmation that App\Services\Executive\ExecutiveSummaryService
 * stays fully usable, in French, when the LLM is unavailable. The real
 * App\Services\Narrative\Clients\AnthropicClient binding is left in place
 * (not mocked) — this exercises the actual production wiring, not a test
 * double, per Prompt 15's "the app must never depend on the LLM".
 */
class ExecutiveNarrativeFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_narrative_falls_back_to_the_gabarit_generator_when_no_api_key_is_configured(): void
    {
        Config::set('services.anthropic.api_key', null);
        Config::set('services.anthropic.enabled', true);

        Http::fake(function () {
            throw new RuntimeException('No network call should ever be attempted with no API key configured.');
        });

        $company = Company::factory()->create(['plan' => Plan::Business]);
        Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $resume = app(ExecutiveSummaryService::class)->resumer($company->id);

        $this->assertStringContainsString('Aucune anomalie majeure', $resume->narrative);
        Http::assertNothingSent();
    }

    public function test_narrative_falls_back_when_the_llm_is_explicitly_disabled_even_with_a_key_configured(): void
    {
        Config::set('services.anthropic.api_key', 'a-real-looking-key');
        Config::set('services.anthropic.enabled', false);

        Http::fake(function () {
            throw new RuntimeException('No network call should ever be attempted while disabled.');
        });

        $company = Company::factory()->create(['plan' => Plan::Business]);
        Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $resume = app(ExecutiveSummaryService::class)->resumer($company->id);

        $this->assertStringContainsString('Aucune anomalie majeure', $resume->narrative);
        Http::assertNothingSent();
    }
}
