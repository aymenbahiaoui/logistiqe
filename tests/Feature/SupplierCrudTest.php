<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CRUD coverage for App\Http\Controllers\SupplierController — /fournisseurs.
 *
 * `Supplier` has no unique column per the schema (see SupplierController's
 * docblock), so no uniqueness test is invented here. Covers soft-delete
 * behaviour and cross-company isolation (same assertion style as
 * tests/Feature/AlertControllerTest.php).
 */
class SupplierCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_a_supplier(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('fournisseurs.store'), [
                'nom' => 'Distrimark SARL',
                'contact' => 'Ahmed Alami',
                'delai_annonce_jours' => 7,
                'conditions_paiement' => '30 jours net',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('suppliers', [
            'company_id' => $company->id,
            'nom' => 'Distrimark SARL',
            'actif' => true,
        ]);
    }

    public function test_update_modifies_a_supplier(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id, 'nom' => 'Ancien nom']);

        $this->actingAs($user)
            ->put(route('fournisseurs.update', $supplier->id), [
                'nom' => 'Nouveau nom',
                'contact' => $supplier->contact,
                'delai_annonce_jours' => $supplier->delai_annonce_jours,
                'conditions_paiement' => $supplier->conditions_paiement,
                'actif' => false,
            ])
            ->assertRedirect();

        $supplier->refresh();
        $this->assertSame('Nouveau nom', $supplier->nom);
        $this->assertFalse($supplier->actif);
    }

    public function test_destroy_soft_deletes_and_disappears_from_index(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->delete(route('fournisseurs.destroy', $supplier->id))
            ->assertRedirect();

        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);

        $response = $this->actingAs($user)->get(route('fournisseurs.index'));

        $response->assertInertia(fn ($page) => $page->where('fournisseurs', []));
    }

    public function test_a_user_cannot_update_or_delete_another_companys_supplier(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $supplierB = Supplier::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA)
            ->put(route('fournisseurs.update', $supplierB->id), [
                'nom' => 'Tentative de modification',
                'delai_annonce_jours' => 5,
            ])
            ->assertNotFound();

        $this->actingAs($userA)
            ->delete(route('fournisseurs.destroy', $supplierB->id))
            ->assertNotFound();

        $this->assertDatabaseHas('suppliers', ['id' => $supplierB->id, 'deleted_at' => null]);
    }

    public function test_nom_is_required(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->post(route('fournisseurs.store'), [
            'delai_annonce_jours' => 5,
        ]);

        $response->assertSessionHasErrors(['nom' => 'Le nom est obligatoire.']);
    }
}
