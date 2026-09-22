<?php

namespace Tests\Feature\Commercial;

use App\Models\Company;
use App\Models\Product;
use App\Models\SalesTarget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Extends the CompanyScope isolation pattern from CompanyScopeTest.php /
 * ForecastSnapshotCompanyScopeTest.php onto App\Models\SalesTarget — a
 * cross-tenant leak of a company's sales objectives would be a critical bug
 * per CLAUDE.md.
 */
class SalesTargetCompanyScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_scope_isolates_companies(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        SalesTarget::factory()->create(['company_id' => $companyA->id]);
        SalesTarget::factory()->create(['company_id' => $companyB->id]);

        $userA = User::factory()->create(['company_id' => $companyA->id, 'role' => 'owner']);
        $this->actingAs($userA);

        $targets = SalesTarget::all();

        $this->assertCount(1, $targets);
        $this->assertSame($companyA->id, $targets->first()->company_id);
    }

    public function test_the_natural_key_unique_index_is_scoped_per_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $productA = Product::factory()->create(['company_id' => $companyA->id]);
        $productB = Product::factory()->create(['company_id' => $companyB->id]);

        $periode = now()->startOfMonth()->toDateString();

        // Same portee/portee_reference "shape" (produit, first active product)
        // in two different companies must not collide on the unique index.
        $targetA = SalesTarget::factory()->pourProduit($productA->id)->create([
            'company_id' => $companyA->id,
            'periode' => $periode,
        ]);
        $targetB = SalesTarget::factory()->pourProduit($productB->id)->create([
            'company_id' => $companyB->id,
            'periode' => $periode,
        ]);

        $this->assertNotSame($targetA->id, $targetB->id);
        $this->assertSame(2, SalesTarget::withoutGlobalScopes()->count());
    }

    /**
     * The controller's own duplicate-guard (see SalesTargetController::store())
     * must never let company A's existing target for a scope block company
     * B from creating its own target for the "same" scope shape.
     */
    public function test_creating_a_target_for_one_company_never_collides_with_anothers(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userB = User::factory()->create(['company_id' => $companyB->id, 'role' => 'owner']);

        SalesTarget::factory()->create([
            'company_id' => $companyA->id,
            'portee' => 'gamme',
            'portee_reference' => 'Alimentaire',
            'periode' => now()->startOfMonth()->toDateString(),
        ]);

        $this->actingAs($userB)->post(route('objectifs.store'), [
            'periode' => now()->startOfMonth()->toDateString(),
            'portee' => 'gamme',
            'portee_reference' => 'Alimentaire',
            'montant_cible_dh' => 50000,
        ])->assertSessionDoesntHaveErrors();

        $this->assertSame(1, SalesTarget::where('company_id', $companyB->id)->count());
    }
}
