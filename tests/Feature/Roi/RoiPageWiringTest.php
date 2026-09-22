<?php

namespace Tests\Feature\Roi;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * /roi (business plan §15) carries no App\Services\Plans\FeatureGate — it's
 * the platform's own argument de vente, available on every plan including
 * Essential. Mirrors the route-access proof pattern already established by
 * tests/Feature/Dlc/DlcFeatureGateTest.php for a genuinely gated module.
 */
class RoiPageWiringTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_renders_for_an_essential_plan_company(): void
    {
        $company = Company::factory()->create([
            'plan' => Plan::Essential->value,
            'activated_at' => CarbonImmutable::now()->subDays(90),
        ]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->get(route('roi.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Roi'));
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get(route('roi.index'))->assertRedirect(route('login'));
    }
}
