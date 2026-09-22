<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Delivery;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CRUD coverage for App\Http\Controllers\VehicleController — /vehicules.
 *
 * `Vehicle` is a genuine hard delete (no SoftDeletes). Per the controller's
 * docblock, `deliveries.vehicle_id` is `cascadeOnDelete()` at the DB level,
 * so destroy() explicitly blocks the delete with a French flash error when
 * deliveries still reference the vehicle, rather than letting the FK
 * silently cascade-erase them. This is the behaviour under test in
 * test_destroy_is_blocked_when_deliveries_reference_the_vehicle.
 */
class VehicleCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_a_vehicle(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('vehicules.store'), [
                'nom' => 'Camion 09',
                'capacite' => 3000,
                'type' => 'Camion',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('vehicles', [
            'company_id' => $company->id,
            'nom' => 'Camion 09',
            'type' => 'Camion',
        ]);
    }

    public function test_update_modifies_a_vehicle(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'nom' => 'Ancien nom']);

        $this->actingAs($user)
            ->put(route('vehicules.update', $vehicle->id), [
                'nom' => 'Nouveau nom',
                'capacite' => $vehicle->capacite,
                'type' => $vehicle->type,
            ])
            ->assertRedirect();

        $this->assertSame('Nouveau nom', $vehicle->fresh()->nom);
    }

    public function test_destroy_deletes_a_vehicle_with_no_deliveries(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->delete(route('vehicules.destroy', $vehicle->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
    }

    public function test_destroy_is_blocked_when_deliveries_reference_the_vehicle(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
        Delivery::factory()->create(['company_id' => $company->id, 'vehicle_id' => $vehicle->id]);

        $response = $this->actingAs($user)->delete(route('vehicules.destroy', $vehicle->id));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Impossible de supprimer ce véhicule : il est utilisé dans des livraisons existantes.');

        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id]);
    }

    public function test_a_user_cannot_update_or_delete_another_companys_vehicle(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $vehicleB = Vehicle::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA)
            ->put(route('vehicules.update', $vehicleB->id), [
                'nom' => 'Tentative de modification',
                'capacite' => $vehicleB->capacite,
                'type' => $vehicleB->type,
            ])
            ->assertNotFound();

        $this->actingAs($userA)
            ->delete(route('vehicules.destroy', $vehicleB->id))
            ->assertNotFound();

        $this->assertDatabaseHas('vehicles', ['id' => $vehicleB->id]);
    }

    public function test_nom_capacite_and_type_are_required(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->post(route('vehicules.store'), []);

        $response->assertSessionHasErrors([
            'nom' => 'Le nom est obligatoire.',
            'capacite' => 'La capacité est obligatoire.',
            'type' => 'Le type est obligatoire.',
        ]);
    }
}
