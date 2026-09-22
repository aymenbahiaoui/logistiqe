<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for the print-friendly "feuille de route" page
 * (App\Http\Controllers\DeliveryController::feuilleDeRoute(), GET
 * /livraisons/{delivery}/feuille-de-route -> resources/js/Pages/
 * FeuilleDeRoute.jsx).
 */
class FeuilleDeRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_renders_the_ordered_stop_list_for_one_delivery(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'nom' => 'Camion 01']);
        $delivery = Delivery::factory()->create(['company_id' => $company->id, 'vehicle_id' => $vehicle->id]);
        $customer1 = Customer::factory()->create(['company_id' => $company->id, 'nom' => 'Client A']);
        $customer2 = Customer::factory()->create(['company_id' => $company->id, 'nom' => 'Client B']);
        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'customer_id' => $customer2->id, 'ordre' => 2]);
        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'customer_id' => $customer1->id, 'ordre' => 1]);

        $response = $this->actingAs($user)->get(route('livraisons.feuille-de-route', $delivery->id));

        $response->assertInertia(fn ($page) => $page
            ->component('FeuilleDeRoute')
            ->where('tournee.vehicleNom', 'Camion 01')
            ->has('tournee.lines', 2)
            ->where('tournee.lines.0.customerNom', 'Client A')
            ->where('tournee.lines.1.customerNom', 'Client B')
        );
    }

    public function test_a_user_cannot_view_another_companys_feuille_de_route(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $deliveryB = Delivery::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA)
            ->get(route('livraisons.feuille-de-route', $deliveryB->id))
            ->assertNotFound();
    }
}
