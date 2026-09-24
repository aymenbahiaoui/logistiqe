<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Jobs\RecalculateStockClassification;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Agent Stock's missing `alerts` integration (App\Services\Alerts\
 * Generators\StockAlertGenerator, wired into
 * App\Jobs\RecalculateStockClassification). Pure classification-decision
 * rules stay covered by tests/Unit/Services/Inventory/StockClassifierTest.php;
 * App\Services\Alerts\AlertEngine's own dedup/reopen/resolve rules stay
 * covered by tests/Feature/AlertEngineTest.php — this file only covers the
 * wiring between the two for this specific agent.
 */
class StockAlertGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_risque_rupture_classification_produces_an_agent_stock_alert(): void
    {
        $company = Company::factory()->create();
        $product = $this->creerProduitEnRisqueDeRupture($company);

        RecalculateStockClassification::dispatch($company->id, [$product->id]);

        $alerte = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_stock')
            ->where('alertable_id', $product->id)
            ->firstOrFail();

        $this->assertSame('stock_risque_rupture', $alerte->type);
        $this->assertSame(AlertLevel::ActionRequise, $alerte->niveau);
        $this->assertSame(AlertStatus::Ouverte, $alerte->statut);
        $this->assertNotNull($alerte->premiere_detection_le);
    }

    /**
     * Perimeter-scoping proof for the real job wiring (see also the
     * generator-level proof in AlertEngineTest): recomputing ONLY product A
     * must not auto-resolve product B's still-open agent_stock alert, even
     * though product B is no longer part of THIS run's classification pass.
     */
    public function test_recompute_scoped_to_one_product_does_not_resolve_another_products_alert(): void
    {
        $company = Company::factory()->create();
        $productA = $this->creerProduitEnRisqueDeRupture($company, 'REF-A');
        $productB = $this->creerProduitEnRisqueDeRupture($company, 'REF-B');

        // Full-company run: both products get an agent_stock alert.
        RecalculateStockClassification::dispatch($company->id);

        $alerteB = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_stock')
            ->where('type', 'stock_risque_rupture')
            ->where('alertable_id', $productB->id)
            ->firstOrFail();

        // Fix product A's stock so it's no longer at risk (same healthy
        // level used by tests/Feature/StockClassificationTest.php: 1000
        // units against a 10 units/day velocity => 100 days of coverage,
        // squarely inside the default StockNormal band), then recompute
        // ONLY product A.
        $productA->stockItems()->update(['quantite_disponible' => 1000]);
        RecalculateStockClassification::dispatch($company->id, [$productA->id]);

        // Queried by the ORIGINAL type: whatever product A's new status is
        // (StockNormal produces no candidate at all; some other non-normal
        // status would produce a different `type`), the stock_risque_rupture
        // alert for product A specifically must no longer be open.
        $alerteA = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_stock')
            ->where('type', 'stock_risque_rupture')
            ->where('alertable_id', $productA->id)
            ->firstOrFail();
        $this->assertSame(AlertStatus::Traitee, $alerteA->statut, 'product A recovered and was in the perimeter: must resolve');

        $alerteB->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alerteB->statut, 'product B was outside this run\'s perimeter: must stay open');
    }

    private function creerProduitEnRisqueDeRupture(Company $company, string $reference = 'REF-1'): Product
    {
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'reference' => $reference,
            'actif' => true,
            'supplier_id' => null,
        ]);

        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 50,
            // Pinned: StockItemFactory gives a random DLC 30 % of the time,
            // and StockClassifier deliberately ranks DlcProche above
            // RisqueRupture — a near DLC then (correctly) yields no rupture
            // alert, which made this test fail intermittently.
            'dlc' => null,
        ]);

        for ($i = 1; $i <= 40; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 10,
            ]);
        }

        return $product;
    }
}
