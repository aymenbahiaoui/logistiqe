<?php

namespace Tests\Feature\Entrepot;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Enums\MovementType;
use App\Models\Alert;
use App\Models\Company;
use App\Models\FifoViolation;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Agent Entrepôt's `alerts` integration: creating a `sortie` StockMovement
 * that violates FIFO (via Eloquent, exactly how App\Observers\
 * StockMovementObserver fires in production) must automatically produce an
 * `agent_entrepot` alert, end to end — mirrors the proof pattern already
 * established by tests/Feature/StockAlertGenerationTest.php (creation +
 * perimeter-scoped isolation) and tests/Feature/AlertEngineTest.php
 * (dedup, covered generically there — not re-proven here).
 */
class EntrepotAlertGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fifo_violation_produces_an_agent_entrepot_alert(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => null]);

        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 20,
            'dlc' => now()->addDays(5),
        ]);
        $lotRecent = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 30,
            'dlc' => now()->addDays(30),
        ]);

        // Creating this movement through Eloquent fires
        // App\Observers\StockMovementObserver::created() automatically.
        StockMovement::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'stock_item_id' => $lotRecent->id,
            'type' => MovementType::Sortie,
            'quantite' => 5,
            'date_mouvement' => now(),
        ]);

        $violation = FifoViolation::where('company_id', $company->id)->firstOrFail();

        $alerte = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_entrepot')
            ->where('alertable_id', $violation->id)
            ->firstOrFail();

        $this->assertSame('fifo_violation', $alerte->type);
        $this->assertSame(AlertLevel::Vigilance, $alerte->niveau);
        $this->assertSame(AlertStatus::Ouverte, $alerte->statut);
        $this->assertStringContainsString($product->designation, $alerte->explication);
        $this->assertNotNull($alerte->action_recommandee);
    }

    public function test_no_alert_is_created_when_the_movement_is_fifo_compliant(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => null]);

        $lotAncien = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 20,
            'dlc' => now()->addDays(5),
        ]);

        StockMovement::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'stock_item_id' => $lotAncien->id,
            'type' => MovementType::Sortie,
            'quantite' => 5,
            'date_mouvement' => now(),
        ]);

        $this->assertSame(0, FifoViolation::where('company_id', $company->id)->count());
        $this->assertSame(0, Alert::where('company_id', $company->id)->where('agent_emetteur', 'agent_entrepot')->count());
    }

    /**
     * Perimeter-scoping proof (mirrors StockAlertGenerationTest's second
     * test): a FIFO violation detected on product A's movement must not
     * touch product B's independent, still-open agent_entrepot alert — each
     * violation is scoped to its own FifoViolation id (see
     * EntrepotAlertGenerator's docblock), so this is naturally exercised by
     * two unrelated violations coexisting untouched.
     */
    public function test_a_violation_on_one_product_does_not_affect_another_products_alert(): void
    {
        $company = Company::factory()->create();

        $productA = Product::factory()->create(['company_id' => $company->id, 'reference' => 'REF-A', 'supplier_id' => null]);
        $productB = Product::factory()->create(['company_id' => $company->id, 'reference' => 'REF-B', 'supplier_id' => null]);

        foreach ([$productA, $productB] as $product) {
            StockItem::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'quantite_disponible' => 20,
                'dlc' => now()->addDays(5),
            ]);
            $lotRecent = StockItem::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'quantite_disponible' => 30,
                'dlc' => now()->addDays(30),
            ]);

            StockMovement::create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'stock_item_id' => $lotRecent->id,
                'type' => MovementType::Sortie,
                'quantite' => 5,
                'date_mouvement' => now(),
            ]);
        }

        $violationA = FifoViolation::where('company_id', $company->id)->where('product_id', $productA->id)->firstOrFail();
        $violationB = FifoViolation::where('company_id', $company->id)->where('product_id', $productB->id)->firstOrFail();

        $alerteA = Alert::where('alertable_id', $violationA->id)->where('agent_emetteur', 'agent_entrepot')->firstOrFail();
        $alerteB = Alert::where('alertable_id', $violationB->id)->where('agent_emetteur', 'agent_entrepot')->firstOrFail();

        $this->assertSame(AlertStatus::Ouverte, $alerteA->statut);
        $this->assertSame(AlertStatus::Ouverte, $alerteB->statut);
        $this->assertNotSame($alerteA->id, $alerteB->id);
    }
}
