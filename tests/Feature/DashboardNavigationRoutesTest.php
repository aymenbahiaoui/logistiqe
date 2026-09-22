<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Delivery;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Coverage for the 5 routes newly wired for SidebarNav's real routed
 * navigation (see resources/js/components/logistics-dashboard/SidebarNav.jsx
 * -> AchatController, DeliveryController, AnalyticsController,
 * ReportController, SettingsController): each must return 200 for an
 * authenticated user and redirect a guest to the login screen, matching the
 * auth-gating convention already established for every other dashboard
 * route (all live under the `auth` middleware group in routes/web.php,
 * alongside /dashboard, /stock, /forecast, etc.).
 */
class DashboardNavigationRoutesTest extends TestCase
{
    use RefreshDatabase;

    public static function routeNameProvider(): array
    {
        return [
            'achats' => ['achats.index'],
            'livraisons' => ['livraisons.index'],
            'analyses' => ['analyses.index'],
            'rapports' => ['rapports.index'],
            'parametres' => ['parametres.index'],
        ];
    }

    #[DataProvider('routeNameProvider')]
    public function test_route_is_accessible_to_an_authenticated_user(string $routeName): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        PurchaseOrder::factory()->create(['company_id' => $company->id]);
        Delivery::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->get(route($routeName))
            ->assertOk();
    }

    #[DataProvider('routeNameProvider')]
    public function test_route_redirects_a_guest_to_login(string $routeName): void
    {
        $this->get(route($routeName))
            ->assertRedirect(route('login'));
    }
}
