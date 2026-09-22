<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * End-to-end coverage for App\Http\Controllers\DeliveryController::planifier()
 * (POST /livraisons/planifier), backed by App\Services\Transport\
 * DeliveryPlanner. Unit-level coverage of the planner's pure grouping/
 * assignment/ordering rules lives in
 * tests/Unit/Services/Transport/DeliveryPlannerTest.php — this file only
 * exercises the DB-touching orchestration + controller wiring + multi-
 * tenant isolation.
 */
class DeliveryPlanningTest extends TestCase
{
    use RefreshDatabase;

    public function test_planifier_creates_deliveries_and_ordered_lines_from_the_pending_pool(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'capacite' => 100]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $customer = Customer::factory()->create(['company_id' => $company->id, 'zone' => 'Maarif', 'ville' => 'Casablanca']);
        $sale = Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'quantite' => 40,
        ]);

        $response = $this->actingAs($user)->post(route('livraisons.planifier'), [
            'date_livraison' => '2026-10-05',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $delivery = Delivery::where('company_id', $company->id)->firstOrFail();
        $this->assertSame($vehicle->id, $delivery->vehicle_id);
        $this->assertSame('2026-10-05', $delivery->date_livraison->toDateString());
        $this->assertSame('planifiee', $delivery->statut->value);

        $ligne = DeliveryLine::where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame($customer->id, $ligne->customer_id);
        $this->assertSame(1, $ligne->ordre);
        $this->assertSame('en_attente', $ligne->statut->value);
    }

    public function test_a_sale_already_referenced_by_a_delivery_line_is_not_replanned(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Vehicle::factory()->create(['company_id' => $company->id, 'capacite' => 100]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $customer = Customer::factory()->create(['company_id' => $company->id]);
        $sale = Sale::factory()->create(['company_id' => $company->id, 'product_id' => $product->id, 'customer_id' => $customer->id, 'quantite' => 10]);

        $existingDelivery = Delivery::factory()->create(['company_id' => $company->id]);
        DeliveryLine::factory()->create([
            'company_id' => $company->id,
            'delivery_id' => $existingDelivery->id,
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'ordre' => 1,
        ]);

        $this->actingAs($user)->post(route('livraisons.planifier'), ['date_livraison' => '2026-10-05'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Aucune commande en attente de livraison à planifier.');

        // Still exactly the one pre-existing DeliveryLine for this sale.
        $this->assertSame(1, DeliveryLine::where('sale_id', $sale->id)->count());
    }

    /**
     * Règle métier : quand la demande d'une zone dépasse la capacité de
     * tous les véhicules disponibles, les commandes en surplus restent NON
     * planifiées (pas de DeliveryLine créée) plutôt que d'être ignorées
     * silencieusement — elles réapparaissent donc dans le pool au prochain
     * chargement de la page.
     */
    public function test_overflow_beyond_all_vehicle_capacity_leaves_sales_unplanned_and_is_reported(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Vehicle::factory()->create(['company_id' => $company->id, 'capacite' => 50]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $customerA = Customer::factory()->create(['company_id' => $company->id, 'zone' => 'Maarif']);
        $customerB = Customer::factory()->create(['company_id' => $company->id, 'zone' => 'Maarif']);
        $saleA = Sale::factory()->create(['company_id' => $company->id, 'product_id' => $product->id, 'customer_id' => $customerA->id, 'quantite' => 40]);
        $saleB = Sale::factory()->create(['company_id' => $company->id, 'product_id' => $product->id, 'customer_id' => $customerB->id, 'quantite' => 40]);

        $response = $this->actingAs($user)->post(route('livraisons.planifier'), ['date_livraison' => '2026-10-05']);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertStringContainsString('restent non assignées', session('success'));

        // Exactly one of the two sales got a DeliveryLine (the vehicle fits
        // one 40-unit stop out of its 50 capacity, not two).
        $planifiees = DeliveryLine::whereIn('sale_id', [$saleA->id, $saleB->id])->count();
        $this->assertSame(1, $planifiees);
    }

    public function test_no_pending_sales_produces_an_informative_error_and_creates_nothing(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Vehicle::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)->post(route('livraisons.planifier'), ['date_livraison' => '2026-10-05'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Aucune commande en attente de livraison à planifier.');

        $this->assertSame(0, Delivery::count());
    }

    public function test_date_livraison_is_required(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)->post(route('livraisons.planifier'), [])
            ->assertSessionHasErrors(['date_livraison' => 'La date de livraison est obligatoire.']);
    }

    /**
     * Isolation multi-tenant : planifier une tournée pour l'entreprise A ne
     * doit jamais consommer les véhicules ou les commandes de l'entreprise
     * B, ni créer de Delivery pour B.
     */
    public function test_planning_is_isolated_per_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        Vehicle::factory()->create(['company_id' => $companyA->id, 'capacite' => 100]);
        $vehicleB = Vehicle::factory()->create(['company_id' => $companyB->id, 'capacite' => 100]);

        $productA = Product::factory()->create(['company_id' => $companyA->id]);
        $customerA = Customer::factory()->create(['company_id' => $companyA->id]);
        Sale::factory()->create(['company_id' => $companyA->id, 'product_id' => $productA->id, 'customer_id' => $customerA->id, 'quantite' => 10]);

        $productB = Product::factory()->create(['company_id' => $companyB->id]);
        $customerB = Customer::factory()->create(['company_id' => $companyB->id]);
        $saleB = Sale::factory()->create(['company_id' => $companyB->id, 'product_id' => $productB->id, 'customer_id' => $customerB->id, 'quantite' => 10]);

        $this->actingAs($userA)->post(route('livraisons.planifier'), ['date_livraison' => '2026-10-05'])
            ->assertRedirect();

        $this->assertSame(0, Delivery::where('company_id', $companyB->id)->count());
        $this->assertSame(0, DeliveryLine::where('sale_id', $saleB->id)->count());

        $delivery = Delivery::where('company_id', $companyA->id)->firstOrFail();
        $this->assertNotSame($vehicleB->id, $delivery->vehicle_id);
    }
}
