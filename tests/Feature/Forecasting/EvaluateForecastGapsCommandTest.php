<?php

namespace Tests\Feature\Forecasting;

use App\Models\Company;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluateForecastGapsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_evaluates_a_due_snapshot_against_realized_sales(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        $periodeDebut = now()->subDays(40)->startOfDay();
        $periodeFin = now()->subDays(11)->startOfDay();

        $snapshot = ForecastSnapshot::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'periode_debut' => $periodeDebut->toDateString(),
            'periode_fin' => $periodeFin->toDateString(),
            'horizon_jours' => 30,
            'quantite_prevue' => 100.0,
            'evalue_le' => null,
        ]);

        // 60 unités réparties dans la période -> écart de -40% vs prévu.
        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => $periodeDebut->copy()->addDays(5)->toDateString(),
            'quantite' => 60,
        ]);
        // En dehors de la période : ne doit pas être compté.
        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => $periodeFin->copy()->addDays(5)->toDateString(),
            'quantite' => 1000,
        ]);

        $this->artisan('forecast:evaluer-ecarts', ['--company' => $company->id])->assertExitCode(0);

        $snapshot->refresh();

        $this->assertNotNull($snapshot->evalue_le);
        $this->assertEqualsWithDelta(60.0, (float) $snapshot->quantite_reelle, 0.001);
        $this->assertEqualsWithDelta(-40.0, (float) $snapshot->ecart_pourcentage, 0.01);
    }

    public function test_a_snapshot_whose_period_has_not_ended_yet_is_left_unevaluated(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        $snapshot = ForecastSnapshot::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'periode_debut' => now()->toDateString(),
            'periode_fin' => now()->addDays(30)->toDateString(),
            'evalue_le' => null,
        ]);

        $this->artisan('forecast:evaluer-ecarts', ['--company' => $company->id])->assertExitCode(0);

        $snapshot->refresh();

        $this->assertNull($snapshot->evalue_le);
        $this->assertNull($snapshot->quantite_reelle);
    }

    /**
     * A snapshot is evaluated exactly once, ever — rerunning the command
     * must never touch an already-evaluated row, even if new Sale rows have
     * since been added to that same period (they belong to a LATER snapshot,
     * not a retroactive rewrite of this one's historical fact).
     */
    public function test_rerunning_never_reevaluates_an_already_evaluated_snapshot(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        $snapshot = ForecastSnapshot::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'periode_debut' => now()->subDays(40)->toDateString(),
            'periode_fin' => now()->subDays(11)->toDateString(),
            'quantite_prevue' => 100.0,
            'quantite_reelle' => 60.0,
            'ecart_pourcentage' => -40.0,
            'evalue_le' => now()->subDays(10),
        ]);

        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => now()->subDays(35)->toDateString(),
            'quantite' => 9999,
        ]);

        $this->artisan('forecast:evaluer-ecarts', ['--company' => $company->id])->assertExitCode(0);

        $snapshot->refresh();

        $this->assertEqualsWithDelta(-40.0, (float) $snapshot->ecart_pourcentage, 0.01);
    }

    public function test_never_touches_another_companys_snapshot(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $productB = Product::factory()->create(['company_id' => $companyB->id]);

        $snapshotB = ForecastSnapshot::factory()->create([
            'company_id' => $companyB->id,
            'product_id' => $productB->id,
            'periode_debut' => now()->subDays(40)->toDateString(),
            'periode_fin' => now()->subDays(11)->toDateString(),
            'evalue_le' => null,
        ]);

        $this->artisan('forecast:evaluer-ecarts', ['--company' => $companyA->id])->assertExitCode(0);

        $snapshotB->refresh();

        $this->assertNull($snapshotB->evalue_le);
    }
}
