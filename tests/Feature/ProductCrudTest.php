<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CRUD coverage for App\Http\Controllers\ProductController — /produits.
 *
 * Focuses on the one place this schema mandates a uniqueness rule
 * (`Product.reference`, scoped per company via Rule::unique(...)->where(...)),
 * the soft-delete behaviour, and the cross-company isolation guaranteed by
 * App\Models\Concerns\BelongsToCompany (implicit route-model binding 404s on
 * another company's row — same assertion style as
 * tests/Feature/AlertControllerTest.php).
 */
class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_a_product(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('produits.store'), [
                'reference' => 'REF-001',
                'designation' => 'Huile de table 1L',
                'gamme' => 'Alimentaire',
                'marque' => 'Lesieur',
                'unite' => 'L',
                'prix_achat' => 10,
                'prix_vente' => 15,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'company_id' => $company->id,
            'reference' => 'REF-001',
            'designation' => 'Huile de table 1L',
        ]);
    }

    public function test_update_modifies_a_product(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id, 'designation' => 'Ancien nom']);

        $this->actingAs($user)
            ->put(route('produits.update', $product->id), [
                'reference' => $product->reference,
                'designation' => 'Nouveau nom',
                'gamme' => $product->gamme,
                'marque' => $product->marque,
                'unite' => $product->unite,
                'prix_achat' => $product->prix_achat,
                'prix_vente' => $product->prix_vente,
            ])
            ->assertRedirect();

        $this->assertSame('Nouveau nom', $product->fresh()->designation);
    }

    public function test_destroy_soft_deletes_and_disappears_from_index(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->delete(route('produits.destroy', $product->id))
            ->assertRedirect();

        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $response = $this->actingAs($user)->get(route('produits.index'));

        $response->assertInertia(fn ($page) => $page->where('produits', []));
    }

    public function test_reference_must_be_unique_within_the_same_company(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Product::factory()->create(['company_id' => $company->id, 'reference' => 'REF-DUP']);

        $this->actingAs($user)
            ->post(route('produits.store'), [
                'reference' => 'REF-DUP',
                'designation' => 'Autre produit',
                'gamme' => 'Alimentaire',
                'marque' => 'Marque',
                'unite' => 'unité',
                'prix_achat' => 5,
                'prix_vente' => 8,
            ])
            ->assertSessionHasErrors('reference');

        $this->assertSame(1, Product::where('reference', 'REF-DUP')->count());
    }

    public function test_reference_may_repeat_across_different_companies(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userB = User::factory()->create(['company_id' => $companyB->id]);
        Product::factory()->create(['company_id' => $companyA->id, 'reference' => 'REF-SHARED']);

        $this->actingAs($userB)
            ->post(route('produits.store'), [
                'reference' => 'REF-SHARED',
                'designation' => 'Produit entreprise B',
                'gamme' => 'Alimentaire',
                'marque' => 'Marque',
                'unite' => 'unité',
                'prix_achat' => 5,
                'prix_vente' => 8,
            ])
            ->assertSessionDoesntHaveErrors('reference')
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'company_id' => $companyB->id,
            'reference' => 'REF-SHARED',
        ]);
        // Company scoping (App\Models\Scopes\CompanyScope) means a plain
        // query as the acting user only sees their own company's row here —
        // bypass the scope to prove both rows genuinely exist in the table.
        $this->assertSame(2, Product::withoutGlobalScopes()->where('reference', 'REF-SHARED')->count());
    }

    public function test_a_user_cannot_update_or_delete_another_companys_product(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $productB = Product::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA)
            ->put(route('produits.update', $productB->id), [
                'reference' => $productB->reference,
                'designation' => 'Tentative de modification',
                'gamme' => $productB->gamme,
                'marque' => $productB->marque,
                'unite' => $productB->unite,
                'prix_achat' => $productB->prix_achat,
                'prix_vente' => $productB->prix_vente,
            ])
            ->assertNotFound();

        $this->actingAs($userA)
            ->delete(route('produits.destroy', $productB->id))
            ->assertNotFound();

        $this->assertDatabaseHas('products', ['id' => $productB->id, 'deleted_at' => null]);
    }

    public function test_reference_is_required(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->post(route('produits.store'), [
            'designation' => 'Produit sans référence',
            'gamme' => 'Alimentaire',
            'marque' => 'Marque',
            'unite' => 'unité',
            'prix_achat' => 5,
            'prix_vente' => 8,
        ]);

        $response->assertSessionHasErrors(['reference' => 'La référence est obligatoire.']);
    }
}
