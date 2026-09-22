<?php

namespace Tests\Feature;

use App\Enums\StorageZoneType;
use App\Models\Company;
use App\Models\StockItem;
use App\Models\StorageZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CRUD coverage for App\Http\Controllers\StorageZoneController —
 * /zones-stockage.
 *
 * `StorageZone` is a genuine hard delete (no SoftDeletes). Per the
 * controller's docblock, `stock_items.storage_zone_id` is
 * `cascadeOnDelete()` at the DB level, so destroy() explicitly blocks the
 * delete with a French flash error when stock items still reference the
 * zone, rather than letting the FK silently cascade-erase them. This is the
 * behaviour under test in
 * test_destroy_is_blocked_when_stock_items_reference_the_zone.
 */
class StorageZoneCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_a_storage_zone(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('zones-stockage.store'), [
                'nom' => 'Quai de réception C',
                'type' => StorageZoneType::Reception->value,
                'priorite' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('storage_zones', [
            'company_id' => $company->id,
            'nom' => 'Quai de réception C',
            'type' => StorageZoneType::Reception->value,
            'priorite' => 2,
        ]);
    }

    public function test_update_modifies_a_storage_zone(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $zone = StorageZone::factory()->create(['company_id' => $company->id, 'nom' => 'Ancien nom']);

        $this->actingAs($user)
            ->put(route('zones-stockage.update', $zone->id), [
                'nom' => 'Nouveau nom',
                'type' => $zone->type->value,
                'priorite' => $zone->priorite,
            ])
            ->assertRedirect();

        $this->assertSame('Nouveau nom', $zone->fresh()->nom);
    }

    public function test_destroy_deletes_a_zone_with_no_stock_items(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $zone = StorageZone::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->delete(route('zones-stockage.destroy', $zone->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('storage_zones', ['id' => $zone->id]);
    }

    public function test_destroy_is_blocked_when_stock_items_reference_the_zone(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $zone = StorageZone::factory()->create(['company_id' => $company->id]);
        StockItem::factory()->create(['company_id' => $company->id, 'storage_zone_id' => $zone->id]);

        $response = $this->actingAs($user)->delete(route('zones-stockage.destroy', $zone->id));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Impossible de supprimer cette zone : elle contient du stock existant.');

        $this->assertDatabaseHas('storage_zones', ['id' => $zone->id]);
    }

    public function test_a_user_cannot_update_or_delete_another_companys_zone(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $zoneB = StorageZone::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA)
            ->put(route('zones-stockage.update', $zoneB->id), [
                'nom' => 'Tentative de modification',
                'type' => $zoneB->type->value,
                'priorite' => $zoneB->priorite,
            ])
            ->assertNotFound();

        $this->actingAs($userA)
            ->delete(route('zones-stockage.destroy', $zoneB->id))
            ->assertNotFound();

        $this->assertDatabaseHas('storage_zones', ['id' => $zoneB->id]);
    }

    public function test_nom_and_type_are_required_and_type_must_be_valid(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('zones-stockage.store'), [])
            ->assertSessionHasErrors([
                'nom' => 'Le nom est obligatoire.',
                'type' => 'Le type est obligatoire.',
            ]);

        $this->actingAs($user)
            ->post(route('zones-stockage.store'), ['nom' => 'Zone X', 'type' => 'invalide'])
            ->assertSessionHasErrors(['type' => 'Le type sélectionné est invalide.']);
    }
}
