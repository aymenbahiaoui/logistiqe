<?php

namespace Tests\Feature\Transport;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Services\Transport\DeliveryCostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for App\Services\Transport\DeliveryCostService — the
 * Eloquent-aware orchestrator around the pure DeliveryCostCalculator,
 * assembling one delivery's real stops/vehicle rate, and aggregating costs
 * "par zone" (Agent Transport, Phase 2 §4).
 */
class DeliveryCostServiceTest extends TestCase
{
    use RefreshDatabase;

    private function creerLivraisonAvecClient(Company $company, Vehicle $vehicle, array $customerOverrides, array $saleOverrides = [], int $ordre = 1): DeliveryLine
    {
        $delivery = Delivery::factory()->create(['company_id' => $company->id, 'vehicle_id' => $vehicle->id, 'date_livraison' => now()]);
        $customer = Customer::factory()->create(array_merge(['company_id' => $company->id], $customerOverrides));
        $sale = Sale::factory()->create(array_merge(['company_id' => $company->id, 'customer_id' => $customer->id], $saleOverrides));

        return DeliveryLine::factory()->create([
            'company_id' => $company->id,
            'delivery_id' => $delivery->id,
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'ordre' => $ordre,
        ]);
    }

    public function test_pour_tournee_computes_a_real_cost_when_coordinates_and_rate_are_known(): void
    {
        $company = Company::factory()->create();
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'cout_par_km_dh' => 2.0]);

        $ligne1 = $this->creerLivraisonAvecClient($company, $vehicle, ['latitude' => 33.5731, 'longitude' => -7.5898], [], 1);
        $delivery = $ligne1->delivery;
        DeliveryLine::factory()->create([
            'company_id' => $company->id,
            'delivery_id' => $delivery->id,
            'customer_id' => Customer::factory()->create(['company_id' => $company->id, 'latitude' => 34.0209, 'longitude' => -6.8416])->id,
            'ordre' => 2,
        ]);

        $resultat = app(DeliveryCostService::class)->pourTournee($delivery->fresh());

        $this->assertNotNull($resultat->coutDh);
        $this->assertGreaterThan(0.0, $resultat->coutDh);
    }

    public function test_pour_tournee_is_unavailable_without_a_vehicle_rate(): void
    {
        $company = Company::factory()->create();
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'cout_par_km_dh' => null]);

        $ligne = $this->creerLivraisonAvecClient($company, $vehicle, ['latitude' => 33.5731, 'longitude' => -7.5898]);

        $resultat = app(DeliveryCostService::class)->pourTournee($ligne->delivery);

        $this->assertNull($resultat->coutDh);
    }

    public function test_par_zone_splits_a_deliverys_cost_evenly_across_its_lines_zones(): void
    {
        $company = Company::factory()->create();
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'cout_par_km_dh' => 1.0]);

        $delivery = Delivery::factory()->create(['company_id' => $company->id, 'vehicle_id' => $vehicle->id, 'date_livraison' => now()]);

        $clientA = Customer::factory()->create(['company_id' => $company->id, 'zone' => 'Casablanca', 'latitude' => 33.5731, 'longitude' => -7.5898]);
        $clientB = Customer::factory()->create(['company_id' => $company->id, 'zone' => 'Rabat', 'latitude' => 34.0209, 'longitude' => -6.8416]);

        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'customer_id' => $clientA->id, 'ordre' => 1]);
        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'customer_id' => $clientB->id, 'ordre' => 2]);

        $parZone = app(DeliveryCostService::class)->parZone($company);

        $this->assertCount(2, $parZone);
        $totalCouvert = array_sum(array_column($parZone, 'coutTotalDh'));
        $coutTournee = app(DeliveryCostService::class)->pourTournee($delivery->fresh())->coutDh;
        $this->assertEqualsWithDelta($coutTournee, $totalCouvert, 0.01);

        foreach ($parZone as $ligneZone) {
            $this->assertSame(1, $ligneZone['nombreLivraisons']);
        }
    }

    public function test_par_zone_excludes_deliveries_older_than_the_rolling_window(): void
    {
        $company = Company::factory()->create();
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'cout_par_km_dh' => 1.0]);

        $delivery = Delivery::factory()->create(['company_id' => $company->id, 'vehicle_id' => $vehicle->id, 'date_livraison' => now()->subDays(200)]);
        $client = Customer::factory()->create(['company_id' => $company->id, 'zone' => 'Casablanca', 'latitude' => 33.5731, 'longitude' => -7.5898]);
        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'customer_id' => $client->id]);

        $parZone = app(DeliveryCostService::class)->parZone($company);

        $this->assertSame([], $parZone);
    }

    public function test_par_zone_only_aggregates_the_requesting_companys_deliveries(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $vehicleB = Vehicle::factory()->create(['company_id' => $companyB->id, 'cout_par_km_dh' => 1.0]);

        $deliveryB = Delivery::factory()->create(['company_id' => $companyB->id, 'vehicle_id' => $vehicleB->id, 'date_livraison' => now()]);
        $clientB = Customer::factory()->create(['company_id' => $companyB->id, 'zone' => 'Marrakech', 'latitude' => 31.6295, 'longitude' => -7.9811]);
        DeliveryLine::factory()->create(['company_id' => $companyB->id, 'delivery_id' => $deliveryB->id, 'customer_id' => $clientB->id]);

        $parZoneA = app(DeliveryCostService::class)->parZone($companyA);

        $this->assertSame([], $parZoneA);
    }
}
