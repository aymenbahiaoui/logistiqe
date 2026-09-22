<?php

namespace Tests\Feature\Plans;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Prompt 16 — the "nombre de produits" quantitative limit
 * (App\Services\Plans\QuotaTracker::produits(), enforced in
 * ProductController::store()). Reaching the limit blocks only NEW product
 * creation, with a clear message — existing products are never touched.
 */
class ProductQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_creation_succeeds_while_under_the_plan_limit(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('produits.store'), $this->donneesProduit())
            ->assertRedirect();

        $this->assertSame(1, Product::where('company_id', $company->id)->count());
    }

    public function test_product_creation_is_blocked_once_the_plan_limit_is_reached_without_losing_existing_products(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);
        $user = User::factory()->create(['company_id' => $company->id]);

        // Plan::Essential::limiteProduits() is 200.
        Product::factory()->count(200)->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->post(route('produits.store'), $this->donneesProduit());

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Limite atteinte', session('error'));
        $this->assertSame(200, Product::where('company_id', $company->id)->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesProduit(): array
    {
        return [
            'reference' => 'REF-001',
            'designation' => 'Produit test',
            'gamme' => 'Gamme A',
            'marque' => 'Marque X',
            'unite' => 'unité',
            'prix_achat' => 10,
            'prix_vente' => 15,
        ];
    }
}
