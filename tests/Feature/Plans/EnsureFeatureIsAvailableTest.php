<?php

namespace Tests\Feature\Plans;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Prompt 16 — route-level plan gating (see routes/web.php's `feature:xxx`
 * groups and App\Http\Middleware\EnsureFeatureIsAvailable). A blocked
 * request must redirect with a French `flash.error` message — never a raw
 * 403/abort — and must never lose or touch any data either way.
 */
class EnsureFeatureIsAvailableTest extends TestCase
{
    use RefreshDatabase;

    public function test_essential_plan_is_redirected_away_from_a_business_tier_route_with_a_message(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->get(route('dlc.index'));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Suivi DLC', session('error'));
    }

    public function test_business_plan_can_access_a_business_tier_route(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Business]);
        $user = User::factory()->create(['company_id' => $company->id]);

        // achats.index has no secondary gate of its own (unlike dlc.index,
        // which separately redirects when the company has zero perishable
        // products — see DlcController) — this test is purely about the
        // `feature:achats` middleware.
        $this->actingAs($user)
            ->get(route('achats.index'))
            ->assertOk();
    }

    public function test_advanced_plan_can_access_a_business_tier_route(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Advanced]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->get(route('achats.index'))
            ->assertOk();
    }

    public function test_essential_plan_can_still_access_an_ungated_essential_tier_route(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->get(route('stock.index'))
            ->assertOk();
    }

    public function test_essential_plan_is_blocked_from_achats_zones_stockage_vehicules_and_livraisons(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $routesBloquees = ['achats.index', 'zones-stockage.index', 'vehicules.index', 'livraisons.index'];

        foreach ($routesBloquees as $nomRoute) {
            $this->actingAs($user)
                ->get(route($nomRoute))
                ->assertRedirect(route('dashboard'));
        }
    }
}
