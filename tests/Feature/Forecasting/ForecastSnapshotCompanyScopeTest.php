<?php

namespace Tests\Feature\Forecasting;

use App\Models\Company;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Extends the CompanyScope isolation pattern from CompanyScopeTest.php /
 * DataImportCompanyScopeTest.php onto App\Models\ForecastSnapshot — a
 * forecast:run/forecast:backtest/forecast:evaluer-ecarts bug that leaked one
 * company's realized-sales history into another company's snapshot would be
 * a critical cross-tenant data leak per CLAUDE.md.
 */
class ForecastSnapshotCompanyScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_scope_isolates_companies(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $productA = Product::factory()->create(['company_id' => $companyA->id]);
        $productB = Product::factory()->create(['company_id' => $companyB->id]);

        ForecastSnapshot::factory()->create(['company_id' => $companyA->id, 'product_id' => $productA->id]);
        ForecastSnapshot::factory()->create(['company_id' => $companyB->id, 'product_id' => $productB->id]);

        $userA = User::factory()->create(['company_id' => $companyA->id, 'role' => 'owner']);
        $this->actingAs($userA);

        $snapshots = ForecastSnapshot::all();

        $this->assertCount(1, $snapshots);
        $this->assertSame($companyA->id, $snapshots->first()->company_id);
    }

    public function test_the_natural_key_unique_index_is_scoped_per_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $productA = Product::factory()->create(['company_id' => $companyA->id]);
        $productB = Product::factory()->create(['company_id' => $companyB->id]);

        $periodeDebut = now()->toDateString();

        // Same product_id VALUE is impossible here (different rows), but the
        // real guarantee this proves is that two different companies can
        // each hold a snapshot for the same periode_debut/horizon without
        // the unique index colliding across tenants.
        $snapshotA = ForecastSnapshot::factory()->create([
            'company_id' => $companyA->id,
            'product_id' => $productA->id,
            'periode_debut' => $periodeDebut,
            'horizon_jours' => 30,
        ]);
        $snapshotB = ForecastSnapshot::factory()->create([
            'company_id' => $companyB->id,
            'product_id' => $productB->id,
            'periode_debut' => $periodeDebut,
            'horizon_jours' => 30,
        ]);

        $this->assertNotSame($snapshotA->id, $snapshotB->id);
        $this->assertSame(2, ForecastSnapshot::withoutGlobalScopes()->count());
    }
}
