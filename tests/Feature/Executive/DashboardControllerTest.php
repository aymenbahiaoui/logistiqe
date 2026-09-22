<?php

namespace Tests\Feature\Executive;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * DashboardController::index() wiring: the eager CA card renders on the
 * initial load, while the heavier Agent Exécutif blocks (kpis, alertsFeed,
 * narrative) are genuinely deferred (Inertia::defer()) — i.e. NOT present on
 * the initial response, matching the pattern already established by
 * App\Http\Controllers\ForecastController for demandChartData.
 */
class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_load_renders_the_eager_revenue_kpi_and_defers_the_heavier_blocks(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('revenueKpi.label')
                ->has('revenueKpi.value')
                ->has('revenueKpi.sparkline')
                ->missing('kpis')
                ->missing('alertsFeed')
                ->missing('narrative')
            );
    }

    public function test_deferred_blocks_resolve_on_the_follow_up_partial_reload(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('kpis', 4)
                    ->has('alertsFeed')
                    ->has('narrative')
                )
            );
    }
}
