<?php

namespace Tests\Feature;

use App\Enums\StockClassificationStatus;
use App\Jobs\RecalculateStockClassification;
use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\StockClassification;
use App\Models\StockItem;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The "boucle fermée" requirement: when a supplier has a track record (>=
 * App\Services\Achats\SupplierLeadTimeEstimator::SEUIL_ECHANTILLON_FIABLE
 * completed orders) of delivering LATER than announced, Agent Stock's
 * reorder-point calculation must use that REAL, observed lead time instead
 * of the raw `delai_annonce_jours`, producing a HIGHER reorder point (more
 * safety margin) than an otherwise-identical product/supplier pair with no
 * such history (which falls back to the announced figure).
 *
 * Both scenarios use perfectly steady daily sales (10 units/day, zero
 * variance) so App\Services\Logistics\ReorderPointCalculator's statistical
 * safety-stock term is exactly zero in both cases (écart-type = 0) —
 * isolating the lead-time figure as the ONLY variable that can move the
 * reorder point (pointDeCommande = vitesse × délai, nothing else), which in
 * turn flips App\Services\Inventory\StockClassifier's
 * `stockDisponible <= pointDeCommande` RisqueRupture test at a fixed stock
 * level of 100 units:
 *   - announced délai = 5j  -> pointDeCommande ≈ 50  -> 100 units is SAFE.
 *   - observed délai  = 20j -> pointDeCommande ≈ 200 -> 100 units is AT RISK.
 */
class ReorderPointClosedLoopTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_supplier_with_longer_than_announced_real_lead_time_yields_a_higher_reorder_point(): void
    {
        $company = Company::factory()->create();

        // Scenario A: supplier with 5 completed orders, each taking 20 real
        // days from commande to reception — far longer than its 5-day
        // announced delay.
        $supplierLent = Supplier::factory()->create(['company_id' => $company->id, 'delai_annonce_jours' => 5]);
        $productA = Product::factory()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplierLent->id,
            'reference' => 'REF-LENT',
            // Pinned: ProductFactory randomizes `actif` (90 % true), and the
            // job rightly skips inactive products — leaving it random made
            // this test fail ~1 run in 5.
            'actif' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $dateCommande = now()->subDays(100 + $i * 10);
            PurchaseOrder::factory()->create([
                'company_id' => $company->id,
                'supplier_id' => $supplierLent->id,
                'date_commande' => $dateCommande->toDateString(),
                'date_promise' => $dateCommande->copy()->addDays(5)->toDateString(),
                'date_reception_reelle' => $dateCommande->copy()->addDays(20)->toDateString(),
                'statut' => 'recue',
            ]);
        }

        // Scenario B: supplier with the SAME announced delay but NO order
        // history at all -> falls back to delai_annonce_jours.
        $supplierSansHistorique = Supplier::factory()->create(['company_id' => $company->id, 'delai_annonce_jours' => 5]);
        $productB = Product::factory()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplierSansHistorique->id,
            'reference' => 'REF-FIABLE',
            'actif' => true,
        ]);

        // Identical, perfectly steady sales + stock level for both products.
        foreach ([$productA, $productB] as $produit) {
            StockItem::factory()->create([
                'company_id' => $company->id,
                'product_id' => $produit->id,
                'quantite_disponible' => 100,
                'dlc' => null,
            ]);

            for ($i = 1; $i <= 40; $i++) {
                Sale::factory()->create([
                    'company_id' => $company->id,
                    'product_id' => $produit->id,
                    'date_vente' => now()->subDays($i)->toDateString(),
                    'quantite' => 10,
                ]);
            }
        }

        RecalculateStockClassification::dispatch($company->id, [$productA->id, $productB->id]);

        $classificationA = StockClassification::where('company_id', $company->id)
            ->where('product_id', $productA->id)
            ->firstOrFail();
        $classificationB = StockClassification::where('company_id', $company->id)
            ->where('product_id', $productB->id)
            ->firstOrFail();

        $this->assertSame(
            StockClassificationStatus::RisqueRupture,
            $classificationA->statut,
            'Long real observed lead time (20j) must push the reorder point above the 100-unit stock level.',
        );

        $this->assertNotSame(
            StockClassificationStatus::RisqueRupture,
            $classificationB->statut,
            'With no order history, the short announced lead time (5j) must leave the 100-unit stock level safe.',
        );
    }
}
