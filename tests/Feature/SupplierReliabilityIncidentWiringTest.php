<?php

namespace Tests\Feature;

use App\Enums\StockClassificationStatus;
use App\Jobs\RecalculateStockClassification;
use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Sale;
use App\Models\StockClassification;
use App\Models\StockItem;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Proves that App\Jobs\RecalculateStockClassification (and, by the same
 * shared mapping shape, App\Console\Commands\RunForecastCommand) now feeds
 * App\Services\Logistics\SupplierReliabilityScorer the REAL
 * `purchase_order_lines.incident` flag instead of the previously hardcoded
 * `false`: a supplier whose completed orders carry a recorded incident must
 * score worse than an otherwise-identical supplier without one, and that
 * worse score must visibly raise Agent Stock's calculated reorder point
 * (App\Services\Logistics\ReorderPointCalculator's reliability-factor
 * safety-stock term).
 *
 * Both suppliers/products are IDENTICAL (same on-time delivery timing, same
 * announced/observed lead time, same variable sales history, same low stock
 * level guaranteeing RisqueRupture in both cases) except for the incident
 * flag — isolating it as the only variable that can move the reorder point.
 * The point de commande itself isn't a separate stored column, so it's read
 * back from StockClassificationResult's own French `raison` text (the exact
 * same number StockClassifier put there, not a re-derivation).
 */
class SupplierReliabilityIncidentWiringTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_supplier_with_a_recorded_incident_produces_a_higher_reorder_point_than_an_identical_supplier_without(): void
    {
        $company = Company::factory()->create();

        $supplierFiable = Supplier::factory()->create(['company_id' => $company->id, 'delai_annonce_jours' => 7]);
        $supplierIncident = Supplier::factory()->create(['company_id' => $company->id, 'delai_annonce_jours' => 7]);

        $productFiable = Product::factory()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplierFiable->id,
            'reference' => 'REF-FIABLE',
            // Pinned: ProductFactory randomizes `actif` (90 % true) and the
            // job skips inactive products.
            'actif' => true,
        ]);
        $productIncident = Product::factory()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplierIncident->id,
            'reference' => 'REF-INCIDENT',
            'actif' => true,
        ]);

        $scenarios = [
            ['supplier' => $supplierFiable, 'product' => $productFiable, 'incident' => false],
            ['supplier' => $supplierIncident, 'product' => $productIncident, 'incident' => true],
        ];

        foreach ($scenarios as $scenario) {
            // 5 completed orders, all delivered exactly on time (0 days
            // late) and with a 7-day real order-to-door duration matching
            // the announced delay — isolates the incident flag as the only
            // thing that can move the reliability score (and therefore the
            // reorder point) between the two suppliers.
            for ($i = 0; $i < 5; $i++) {
                $dateCommande = now()->subDays(100 + $i * 10);
                $purchaseOrder = PurchaseOrder::factory()->create([
                    'company_id' => $company->id,
                    'supplier_id' => $scenario['supplier']->id,
                    'date_commande' => $dateCommande->toDateString(),
                    'date_promise' => $dateCommande->copy()->addDays(7)->toDateString(),
                    'date_reception_reelle' => $dateCommande->copy()->addDays(7)->toDateString(),
                    'statut' => 'recue',
                ]);

                PurchaseOrderLine::factory()->create([
                    'company_id' => $company->id,
                    'purchase_order_id' => $purchaseOrder->id,
                    'product_id' => $scenario['product']->id,
                    'quantite_commandee' => 10,
                    'quantite_recue' => 10,
                    'incident' => $scenario['incident'],
                ]);
            }

            StockItem::factory()->create([
                'company_id' => $company->id,
                'product_id' => $scenario['product']->id,
                'quantite_disponible' => 5,
                'dlc' => null,
            ]);

            // Deliberately variable (not perfectly steady) sales, identical
            // for both products: gives a non-zero écart-type so the
            // reliability score's effect on safety stock is actually
            // observable (a zero-variance series would make that term zero
            // regardless of the score — see ReorderPointClosedLoopTest for
            // the complementary case that isolates the lead-time variable
            // instead by relying on exactly that zero-variance property).
            for ($i = 1; $i <= 40; $i++) {
                Sale::factory()->create([
                    'company_id' => $company->id,
                    'product_id' => $scenario['product']->id,
                    'date_vente' => now()->subDays($i)->toDateString(),
                    'quantite' => $i % 2 === 0 ? 15 : 5,
                ]);
            }
        }

        RecalculateStockClassification::dispatch($company->id, [$productFiable->id, $productIncident->id]);

        $classificationFiable = StockClassification::where('company_id', $company->id)
            ->where('product_id', $productFiable->id)
            ->firstOrFail();
        $classificationIncident = StockClassification::where('company_id', $company->id)
            ->where('product_id', $productIncident->id)
            ->firstOrFail();

        $this->assertSame(StockClassificationStatus::RisqueRupture, $classificationFiable->statut);
        $this->assertSame(StockClassificationStatus::RisqueRupture, $classificationIncident->statut);

        $pointFiable = $this->extrairePointDeCommande($classificationFiable->raison);
        $pointIncident = $this->extrairePointDeCommande($classificationIncident->raison);

        $this->assertGreaterThan(
            $pointFiable,
            $pointIncident,
            'A recorded incident must lower the reliability score and therefore raise the safety-stock-driven reorder point.',
        );
    }

    private function extrairePointDeCommande(string $raison): float
    {
        preg_match('/point de commande \(([\d\s]+) unités\)/u', $raison, $matches);
        $this->assertNotEmpty($matches, "Impossible d'extraire le point de commande depuis : {$raison}");

        return (float) str_replace(' ', '', $matches[1]);
    }
}
