<?php

namespace Tests\Feature\Dlc;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The DLC module's feature gate: invisible unless the company has at least
 * one perishable product (see App\Http\Middleware\
 * HandleInertiaRequests::share() -> auth.company.aDesProduitsPerissables,
 * and App\Http\Controllers\DlcController for the direct-navigation
 * fallback).
 */
class DlcFeatureGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_flag_is_false_for_a_company_with_no_perishable_products(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Product::factory()->create(['company_id' => $company->id, 'actif' => true, 'perissable' => false]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertInertia(fn ($page) => $page->where('auth.company.aDesProduitsPerissables', false));
    }

    public function test_shared_flag_is_true_for_a_company_with_at_least_one_perishable_product(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Product::factory()->create(['company_id' => $company->id, 'actif' => true, 'perissable' => true]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertInertia(fn ($page) => $page->where('auth.company.aDesProduitsPerissables', true));
    }

    public function test_dlc_route_redirects_to_dashboard_with_a_flash_message_for_a_non_qualifying_company(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Product::factory()->create(['company_id' => $company->id, 'actif' => true, 'perissable' => false]);

        $response = $this->actingAs($user)->get(route('dlc.index'));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');
    }

    public function test_dlc_route_renders_normally_for_a_qualifying_company(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Product::factory()->create(['company_id' => $company->id, 'actif' => true, 'perissable' => true]);

        $this->actingAs($user)->get(route('dlc.index'))->assertOk();
    }

    public function test_dlc_route_redirects_a_guest_to_login(): void
    {
        $this->get(route('dlc.index'))->assertRedirect(route('login'));
    }
}
