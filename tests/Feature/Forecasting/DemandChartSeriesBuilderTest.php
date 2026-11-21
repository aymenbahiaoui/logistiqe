<?php

namespace Tests\Feature\Forecasting;

use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Forecasting\DemandChartSeriesBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * App\Services\Forecasting\DemandChartSeriesBuilder — the series behind the
 * "Évolution de la demande et des ventes" chart, shared by /forecast and
 * /dashboard.
 *
 * The rules under test are the ones a reader of the chart relies on: one
 * point per completed week, realized quantities summed over that week only,
 * and — the subtle one — a forecast line that never peeks at the week it is
 * predicting.
 */
class DemandChartSeriesBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_one_point_per_completed_week(): void
    {
        CarbonImmutable::setTestNow('2026-05-15 10:00:00');

        $company = Company::factory()->create();
        Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $points = app(DemandChartSeriesBuilder::class)->construire($company->id);

        $this->assertCount(DemandChartSeriesBuilder::SEMAINES, $points);
        $this->assertSame(['date', 'ventesReelles', 'previsionsIA'], array_keys($points[0]));
        // Last point is the week ending today; labels are French "j month".
        $this->assertSame('15 mai', $points[array_key_last($points)]['date']);
    }

    public function test_realized_sales_are_summed_within_their_own_week_only(): void
    {
        CarbonImmutable::setTestNow('2026-05-15 10:00:00');

        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        // Two sales inside the last week (2026-05-09 .. 2026-05-15) and one
        // the day before it starts, which must land on the previous point.
        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => '2026-05-12',
            'quantite' => 30,
        ]);
        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => '2026-05-15',
            'quantite' => 12,
        ]);
        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => '2026-05-08',
            'quantite' => 99,
        ]);

        $points = app(DemandChartSeriesBuilder::class)->construire($company->id);

        $derniere = $points[array_key_last($points)];
        $avantDerniere = $points[array_key_last($points) - 1];

        $this->assertSame(42.0, $derniere['ventesReelles']);
        $this->assertSame(99.0, $avantDerniere['ventesReelles']);
    }

    public function test_the_forecast_line_never_looks_ahead_at_the_week_it_predicts(): void
    {
        CarbonImmutable::setTestNow('2026-05-15 10:00:00');

        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        // A single, very large sale inside the LAST week. With no history
        // before it, a no-lookahead forecast for that week cannot have been
        // influenced by it.
        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => '2026-05-13',
            'quantite' => 5000,
        ]);

        $points = app(DemandChartSeriesBuilder::class)->construire($company->id);
        $derniere = $points[array_key_last($points)];

        $this->assertSame(5000.0, $derniere['ventesReelles']);
        $this->assertLessThan(
            $derniere['ventesReelles'],
            $derniere['previsionsIA'],
            'The forecast for a week must be computed from history strictly before that week.'
        );
    }

    public function test_it_returns_an_empty_series_when_the_company_has_no_active_product(): void
    {
        CarbonImmutable::setTestNow('2026-05-15 10:00:00');

        $company = Company::factory()->create();
        Product::factory()->create(['company_id' => $company->id, 'actif' => false]);

        $this->assertSame([], app(DemandChartSeriesBuilder::class)->construire($company->id));
    }

    public function test_it_ignores_another_company_sales(): void
    {
        CarbonImmutable::setTestNow('2026-05-15 10:00:00');

        $company = Company::factory()->create();
        Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $autre = Company::factory()->create();
        $autreProduit = Product::factory()->create(['company_id' => $autre->id, 'actif' => true]);
        Sale::factory()->create([
            'company_id' => $autre->id,
            'product_id' => $autreProduit->id,
            'date_vente' => '2026-05-13',
            'quantite' => 777,
        ]);

        $points = app(DemandChartSeriesBuilder::class)->construire($company->id);

        $this->assertSame(0.0, $points[array_key_last($points)]['ventesReelles']);
    }

    public function test_the_default_active_index_stays_inside_the_series(): void
    {
        $index = app(DemandChartSeriesBuilder::class)->indexActifParDefaut();

        $this->assertGreaterThanOrEqual(0, $index);
        $this->assertLessThan(DemandChartSeriesBuilder::SEMAINES, $index);
    }
}
