<?php

namespace Tests\Feature\Console;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\CompanyQuotaOverride;
use App\Models\Product;
use App\Services\Plans\QuotaTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) — a
 * per-company quota override, when present, always wins over the plan's
 * own default (App\Services\Plans\QuotaTracker).
 */
class CompanyQuotaOverrideTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_any_override_the_plan_default_applies(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential->value]);

        $resultat = app(QuotaTracker::class)->produits($company->id);

        $this->assertSame(200, $resultat->limite);
    }

    public function test_an_override_replaces_the_plan_default(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential->value]);
        CompanyQuotaOverride::create([
            'company_id' => $company->id,
            'type' => CompanyQuotaOverride::TYPE_PRODUITS,
            'limite' => 500,
        ]);

        $resultat = app(QuotaTracker::class)->produits($company->id);

        $this->assertSame(500, $resultat->limite);
    }

    public function test_an_override_can_explicitly_grant_unlimited_even_on_essential(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential->value]);
        CompanyQuotaOverride::create([
            'company_id' => $company->id,
            'type' => CompanyQuotaOverride::TYPE_PRODUITS,
            'limite' => null,
        ]);

        $resultat = app(QuotaTracker::class)->produits($company->id);

        $this->assertTrue($resultat->illimite());
    }

    public function test_an_override_on_one_quota_type_does_not_affect_the_others(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential->value]);
        CompanyQuotaOverride::create([
            'company_id' => $company->id,
            'type' => CompanyQuotaOverride::TYPE_PRODUITS,
            'limite' => 500,
        ]);

        $tracker = app(QuotaTracker::class);

        $this->assertSame(500, $tracker->produits($company->id)->limite);
        $this->assertSame(5, $tracker->importsCeMois($company->id)->limite);
    }

    public function test_utilise_count_still_reflects_real_usage_with_an_override_active(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential->value]);
        Product::factory()->count(3)->create(['company_id' => $company->id]);
        CompanyQuotaOverride::create([
            'company_id' => $company->id,
            'type' => CompanyQuotaOverride::TYPE_PRODUITS,
            'limite' => 500,
        ]);

        $resultat = app(QuotaTracker::class)->produits($company->id);

        $this->assertSame(3, $resultat->utilise);
        $this->assertSame(500, $resultat->limite);
    }
}
