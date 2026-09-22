<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CRUD coverage for App\Http\Controllers\CustomerController — /clients.
 *
 * `Customer` has no unique column per the schema (see CustomerController's
 * docblock), so no uniqueness test is invented here. Covers soft-delete
 * behaviour and cross-company isolation (same assertion style as
 * tests/Feature/AlertControllerTest.php).
 */
class CustomerCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_a_customer(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'nom' => 'Épicerie Al Amal',
                'ville' => 'Casablanca',
                'zone' => 'Maarif',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('customers', [
            'company_id' => $company->id,
            'nom' => 'Épicerie Al Amal',
            'ville' => 'Casablanca',
        ]);
    }

    public function test_update_modifies_a_customer(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $customer = Customer::factory()->create(['company_id' => $company->id, 'nom' => 'Ancien nom']);

        $this->actingAs($user)
            ->put(route('clients.update', $customer->id), [
                'nom' => 'Nouveau nom',
                'ville' => $customer->ville,
                'zone' => $customer->zone,
            ])
            ->assertRedirect();

        $this->assertSame('Nouveau nom', $customer->fresh()->nom);
    }

    public function test_destroy_soft_deletes_and_disappears_from_index(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $customer = Customer::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->delete(route('clients.destroy', $customer->id))
            ->assertRedirect();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        $response = $this->actingAs($user)->get(route('clients.index'));

        $response->assertInertia(fn ($page) => $page->where('clients', []));
    }

    public function test_a_user_cannot_update_or_delete_another_companys_customer(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $customerB = Customer::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA)
            ->put(route('clients.update', $customerB->id), [
                'nom' => 'Tentative de modification',
                'ville' => $customerB->ville,
                'zone' => $customerB->zone,
            ])
            ->assertNotFound();

        $this->actingAs($userA)
            ->delete(route('clients.destroy', $customerB->id))
            ->assertNotFound();

        $this->assertDatabaseHas('customers', ['id' => $customerB->id, 'deleted_at' => null]);
    }

    public function test_nom_ville_and_zone_are_required(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->post(route('clients.store'), []);

        $response->assertSessionHasErrors([
            'nom' => 'Le nom est obligatoire.',
            'ville' => 'La ville est obligatoire.',
            'zone' => 'La zone est obligatoire.',
        ]);
    }
}
