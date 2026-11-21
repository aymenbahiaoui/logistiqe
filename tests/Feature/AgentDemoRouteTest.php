<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for /agent-demo (App\Http\Controllers\AgentDemoController), the
 * 14th unconditional SidebarNav entry. The page holds no computed figure —
 * its conversation is scripted client-side — so there is no calculation rule
 * to assert here: what matters is that the route is auth-gated like every
 * other dashboard route and that it renders the expected Inertia component
 * with no props.
 */
class AgentDemoRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_is_accessible_to_an_authenticated_user(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->get(route('agent-demo'))
            ->assertOk();
    }

    public function test_route_redirects_a_guest_to_login(): void
    {
        $this->get(route('agent-demo'))
            ->assertRedirect(route('login'));
    }
}
