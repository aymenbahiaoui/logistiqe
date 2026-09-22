<?php

namespace Tests\Feature\Dlc;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Jobs\RecalculateDlcRisk;
use App\Jobs\RecalculateStockClassification;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Agent DLC's alert generation (App\Services\Alerts\Generators\
 * DlcAlertGenerator, wired into App\Jobs\RecalculateDlcRisk) — and the
 * surgical StockAlertGenerator change that stops the OLD, coarser
 * `DlcProche` classification from also producing an `agent_stock` alert for
 * the same lot (see that generator's docblock). Pure escalation-level
 * threshold rules stay covered by
 * tests/Unit/Services/Dlc/DlcRiskAnalyzerTest.php; AlertEngine's own
 * dedup/reopen/resolve rules stay covered by tests/Feature/AlertEngineTest.php
 * — this file only covers the wiring/dedup between the two agents.
 */
class DlcAlertGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_lot_in_destockage_produces_an_agent_dlc_alert(): void
    {
        $company = Company::factory()->create();
        [$product, $stockItem] = $this->creerLotEnDestockage($company);

        RecalculateDlcRisk::dispatch($company->id, [$product->id]);

        $alerte = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_dlc')
            ->where('alertable_id', $stockItem->id)
            ->firstOrFail();

        $this->assertSame('dlc_risque', $alerte->type);
        $this->assertSame(AlertLevel::ActionRequise, $alerte->niveau);
        $this->assertSame(AlertStatus::Ouverte, $alerte->statut);
    }

    /**
     * A lot merely watched (VenteNormaleRenforcee) must NOT create an alert
     * at all — per the mission's explicit "don't create noise" instruction.
     */
    public function test_a_lot_at_the_healthy_escalation_level_produces_no_alert(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'actif' => true,
            'perissable' => true,
            'prix_achat' => 20.0,
        ]);

        $stockItem = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            // 100 unités, vitesse ~10/j (voir ventes ci-dessous),
            // DLC dans 60 jours -> largement au-dessus du seuil de promotion.
            'quantite_disponible' => 100,
            'dlc' => now()->addDays(60)->toDateString(),
        ]);

        for ($i = 1; $i <= 30; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 10,
            ]);
        }

        RecalculateDlcRisk::dispatch($company->id, [$product->id]);

        $this->assertDatabaseMissing('alerts', [
            'company_id' => $company->id,
            'agent_emetteur' => 'agent_dlc',
            'alertable_id' => $stockItem->id,
        ]);
    }

    /**
     * The surgical change: a product whose Agent Stock classification is
     * DlcProche must no longer receive an `agent_stock` alert for it — Agent
     * DLC (`agent_dlc`) now owns DLC alerting entirely. This proves no
     * duplicate/conflicting alert exists about the same lot.
     */
    public function test_stock_alert_generator_no_longer_emits_dlc_proche_alerts(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'actif' => true,
            'perissable' => true,
            'supplier_id' => null,
        ]);

        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 500,
            // Within Agent Stock's default 30-day DLC alert threshold.
            'dlc' => now()->addDays(5)->toDateString(),
        ]);

        for ($i = 1; $i <= 30; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 2,
            ]);
        }

        RecalculateStockClassification::dispatch($company->id, [$product->id]);

        $this->assertDatabaseMissing('alerts', [
            'company_id' => $company->id,
            'agent_emetteur' => 'agent_stock',
            'type' => 'dlc_proche',
        ]);
    }

    /**
     * Perimeter-scoping proof at the lot grain: recomputing ONLY product A's
     * lot must not auto-resolve product B's still-open agent_dlc alert.
     */
    public function test_recompute_scoped_to_one_product_does_not_resolve_another_products_dlc_alert(): void
    {
        $company = Company::factory()->create();
        [$productA, $stockItemA] = $this->creerLotEnDestockage($company, 'REF-DLC-A');
        [$productB, $stockItemB] = $this->creerLotEnDestockage($company, 'REF-DLC-B');

        // Full-company run: both lots get an agent_dlc alert.
        RecalculateDlcRisk::dispatch($company->id);

        $alerteB = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_dlc')
            ->where('alertable_id', $stockItemB->id)
            ->firstOrFail();

        // Sell product A's lot down to nothing so it no longer qualifies as
        // "at risk" at all, then recompute ONLY product A.
        $stockItemA->update(['quantite_disponible' => 0]);
        RecalculateDlcRisk::dispatch($company->id, [$productA->id]);

        $alerteA = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_dlc')
            ->where('alertable_id', $stockItemA->id)
            ->firstOrFail();
        $this->assertSame(AlertStatus::Traitee, $alerteA->statut, 'product A\'s lot emptied out: must resolve');

        $alerteB->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alerteB->statut, 'product B was outside this run\'s perimeter: must stay open');
    }

    /**
     * @return array{0: Product, 1: StockItem}
     */
    private function creerLotEnDestockage(Company $company, string $reference = 'REF-DLC-1'): array
    {
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'reference' => $reference,
            'actif' => true,
            'perissable' => true,
            'prix_achat' => 20.0,
        ]);

        // ~5 unités/jour de vitesse retenue, 100 unités disponibles ->
        // joursNecessaires ~= 20 ; DLC dans 15 jours -> ratio ~= 0.75, dans
        // la bande Destockage (0.5–1.0) avec les seuils par défaut.
        $stockItem = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 100,
            'dlc' => now()->addDays(15)->toDateString(),
        ]);

        for ($i = 1; $i <= 30; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 5,
            ]);
        }

        return [$product, $stockItem];
    }
}
