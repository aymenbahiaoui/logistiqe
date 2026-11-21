<?php

namespace Tests\Feature\Executive;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use App\Services\Forecasting\DemandChartSeriesBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * DashboardController::index() wiring: the eager CA card renders on the
 * initial load, while the heavier Agent Exécutif blocks (kpis, alertsFeed,
 * narrative) plus the demand chart series are genuinely deferred
 * (Inertia::defer()) — i.e. NOT present on the initial response, matching
 * the pattern already established by App\Http\Controllers\ForecastController
 * for demandChartData.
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
                ->missing('demandChartData')
                ->has('defaultActiveChartIndex')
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

    /**
     * The demand chart used to fall back to resources/js/data/dashboardData.js
     * (mock figures) because the page passed it nothing. It must now receive
     * the real series — one point per completed week — from
     * App\Services\Forecasting\DemandChartSeriesBuilder.
     */
    public function test_the_demand_chart_series_resolves_with_one_point_per_week(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('demandChartData', DemandChartSeriesBuilder::SEMAINES)
                    ->has('demandChartData.0.date')
                    ->has('demandChartData.0.ventesReelles')
                    ->has('demandChartData.0.previsionsIA')
                )
            );
    }
}
