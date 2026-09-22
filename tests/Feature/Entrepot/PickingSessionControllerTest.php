<?php

namespace Tests\Feature\Entrepot;

use App\Models\Company;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\PickingSession;
use App\Models\Sale;
use App\Models\StorageZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for App\Http\Controllers\PickingSessionController — the
 * start/stop stopwatch behind Agent Entrepôt's "KPI entrepôt" section (see
 * App\Services\Entrepot\PickingStatsService).
 */
class PickingSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_demarrer_opens_a_new_session_stamped_with_the_current_user_and_the_deliverys_zone(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $zone = StorageZone::factory()->create(['company_id' => $company->id]);
        $delivery = Delivery::factory()->create(['company_id' => $company->id, 'storage_zone_id' => $zone->id]);

        $this->actingAs($user)
            ->post(route('livraisons.picking.demarrer', $delivery->id))
            ->assertRedirect();

        $session = PickingSession::where('delivery_id', $delivery->id)->firstOrFail();
        $this->assertSame($user->id, $session->preparateur_id);
        $this->assertSame($zone->id, $session->zone_principale_id);
        $this->assertNull($session->fin);
    }

    public function test_demarrer_is_idempotent_when_a_session_is_already_open(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)->post(route('livraisons.picking.demarrer', $delivery->id))->assertRedirect();
        $this->actingAs($user)->post(route('livraisons.picking.demarrer', $delivery->id))->assertRedirect();

        $this->assertSame(1, PickingSession::where('delivery_id', $delivery->id)->count());
    }

    public function test_terminer_snapshots_the_deliverys_current_lines_and_closes_the_session(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);

        $sale1 = Sale::factory()->create(['company_id' => $company->id, 'quantite' => 4]);
        $sale2 = Sale::factory()->create(['company_id' => $company->id, 'quantite' => 6]);
        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'sale_id' => $sale1->id]);
        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'sale_id' => $sale2->id]);

        $this->actingAs($user)->post(route('livraisons.picking.demarrer', $delivery->id))->assertRedirect();

        $session = PickingSession::where('delivery_id', $delivery->id)->firstOrFail();
        $session->update(['debut' => now()->subMinutes(10)]);

        $this->actingAs($user)
            ->post(route('livraisons.picking.terminer', $delivery->id))
            ->assertRedirect();

        $session->refresh();
        $this->assertNotNull($session->fin);
        $this->assertSame(2, $session->nombre_lignes);
        $this->assertEquals(10.0, (float) $session->nombre_unites);
        $this->assertNotNull($session->dureeSecondes());
    }

    public function test_terminer_without_an_open_session_returns_an_error_and_creates_nothing(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('livraisons.picking.terminer', $delivery->id))
            ->assertRedirect();

        $this->assertSame(0, PickingSession::where('delivery_id', $delivery->id)->count());
    }

    public function test_a_user_cannot_start_or_stop_picking_on_another_companys_delivery(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $deliveryB = Delivery::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA)->post(route('livraisons.picking.demarrer', $deliveryB->id))->assertNotFound();
        $this->actingAs($userA)->post(route('livraisons.picking.terminer', $deliveryB->id))->assertNotFound();
    }
}
