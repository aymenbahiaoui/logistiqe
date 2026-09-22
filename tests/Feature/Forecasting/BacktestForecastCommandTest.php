<?php

namespace Tests\Feature\Forecasting;

use App\Enums\ForecastSnapshotOrigin;
use App\Models\Company;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BacktestForecastCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * THE pitfall this command exists to avoid (see its class docblock and
     * Prompt 19 §3): a forecast replayed at a past cutoff date must be
     * computed from ONLY the sales that existed strictly before that
     * cutoff. This test plants a steady, modest baseline BEFORE the
     * earliest cutoff, then an enormous, unmistakable sales spike strictly
     * AFTER it (but still within the overall backtest window) — if even a
     * single day of the spike leaked into the earliest cutoff's history,
     * the resulting forecast would be off by two orders of magnitude.
     */
    public function test_never_leaks_sales_that_occur_after_the_cutoff_date(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        // Baseline: a steady ~2 units/day for 100 days, ending 95 days ago.
        for ($i = 195; $i >= 96; $i--) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 2,
            ]);
        }

        // Spike: 500 units/day from 94 days ago through today — strictly
        // AFTER the earliest cutoff this test inspects.
        for ($i = 94; $i >= 0; $i--) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 500,
            ]);
        }

        $this->artisan('forecast:backtest', ['--company' => $company->id, '--mois' => 6])->assertExitCode(0);

        $premierInstantane = ForecastSnapshot::where('company_id', $company->id)
            ->where('product_id', $product->id)
            ->where('horizon_jours', 30)
            ->orderBy('periode_debut')
            ->first();

        $this->assertNotNull($premierInstantane, 'Le tout premier instantané (cutoff le plus ancien) doit exister.');

        // A 500 units/day leak over a 30-day horizon would predict ~15 000
        // units. Only the ~2 units/day baseline was visible before this
        // cutoff, so the real prediction must land far below that.
        $this->assertLessThan(
            300.0,
            (float) $premierInstantane->quantite_prevue,
            'La prévision du premier instantané a été contaminée par des ventes futures.',
        );
    }

    /**
     * A snapshot already written by a genuine forecast:run must never be
     * clobbered by a later backtest covering the same date range.
     */
    public function test_never_overwrites_a_genuine_snapshot_at_the_same_natural_key(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $debutFenetre = now()->subMonths(6)->startOfDay();

        $reel = ForecastSnapshot::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'periode_debut' => $debutFenetre->toDateString(),
            'horizon_jours' => 30,
            'quantite_prevue' => 12345.0,
            'origine' => ForecastSnapshotOrigin::Reel->value,
            'quantite_reelle' => null,
            'ecart_pourcentage' => null,
            'evalue_le' => null,
        ]);

        Sale::factory()->count(5)->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => now()->subDays(200)->toDateString(),
        ]);

        $this->artisan('forecast:backtest', ['--company' => $company->id, '--mois' => 6])->assertExitCode(0);

        $reel->refresh();

        $this->assertEqualsWithDelta(12345.0, (float) $reel->quantite_prevue, 0.001);
        $this->assertSame(ForecastSnapshotOrigin::Reel, $reel->origine);
        $this->assertNull($reel->evalue_le);
    }

    public function test_writes_snapshots_marked_as_backtest_origin_and_already_evaluated(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        for ($i = 150; $i >= 1; $i--) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 3,
            ]);
        }

        $this->artisan('forecast:backtest', ['--company' => $company->id, '--mois' => 6])->assertExitCode(0);

        $instantanes = ForecastSnapshot::where('company_id', $company->id)->where('product_id', $product->id)->get();

        $this->assertGreaterThan(0, $instantanes->count());
        $this->assertTrue($instantanes->every(fn (ForecastSnapshot $s): bool => $s->origine === ForecastSnapshotOrigin::Backtest));
        $this->assertTrue($instantanes->every(fn (ForecastSnapshot $s): bool => $s->evalue_le !== null));
        $this->assertTrue($instantanes->every(fn (ForecastSnapshot $s): bool => $s->ecart_pourcentage !== null || (float) $s->quantite_prevue === 0.0));
    }
}
