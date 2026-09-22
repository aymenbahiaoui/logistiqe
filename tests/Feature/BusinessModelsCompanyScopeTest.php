<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Extends the CompanyScope isolation pattern from CompanyScopeTest.php onto
 * a representative sample of the real multi-tenant business models built in
 * this task. A cross-company data leak here would be a critical bug (see
 * CLAUDE.md and the comments on CompanyScope/BelongsToCompany).
 */
class BusinessModelsCompanyScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_scope_isolates_companies(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        Product::factory()->create(['company_id' => $companyA->id, 'reference' => 'A-0001']);
        Product::factory()->create(['company_id' => $companyB->id, 'reference' => 'B-0001']);

        $userA = User::factory()->create(['company_id' => $companyA->id, 'role' => 'owner']);
        $this->actingAs($userA);

        $products = Product::all();

        $this->assertCount(1, $products);
        $this->assertSame('A-0001', $products->first()->reference);
    }

    public function test_sale_scope_isolates_companies(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $productA = Product::factory()->create(['company_id' => $companyA->id]);
        $productB = Product::factory()->create(['company_id' => $companyB->id]);

        Sale::factory()->create(['company_id' => $companyA->id, 'product_id' => $productA->id, 'montant' => 100]);
        Sale::factory()->create(['company_id' => $companyB->id, 'product_id' => $productB->id, 'montant' => 200]);

        $userA = User::factory()->create(['company_id' => $companyA->id, 'role' => 'owner']);
        $this->actingAs($userA);

        $sales = Sale::all();

        $this->assertCount(1, $sales);
        $this->assertEquals($companyA->id, $sales->first()->company_id);
        $this->assertSame('100.00', (string) $sales->first()->montant);
    }

    public function test_alert_scope_isolates_companies(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        Alert::factory()->create(['company_id' => $companyA->id, 'titre' => 'Alerte A']);
        Alert::factory()->create(['company_id' => $companyB->id, 'titre' => 'Alerte B']);

        $userB = User::factory()->create(['company_id' => $companyB->id, 'role' => 'owner']);
        $this->actingAs($userB);

        $alerts = Alert::all();

        $this->assertCount(1, $alerts);
        $this->assertSame('Alerte B', $alerts->first()->titre);
        $this->assertTrue($alerts->every(fn (Alert $alert) => $alert->company_id === $companyB->id));
    }
}
