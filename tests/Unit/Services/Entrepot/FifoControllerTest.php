<?php

namespace Tests\Unit\Services\Entrepot;

use App\Enums\MovementType;
use App\Models\Company;
use App\Models\FifoViolation;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Services\Entrepot\FifoController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * App\Services\Entrepot\FifoController::verifier() — the FIFO-violation
 * detection logic, exercised directly via factory-created models (per the
 * mission's explicit test approach), independently of the
 * App\Observers\StockMovementObserver wiring (covered separately in
 * tests/Feature/Entrepot/EntrepotAlertGenerationTest.php).
 */
class FifoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_violation_detected_when_a_newer_lot_is_picked_ahead_of_an_older_lot_with_remaining_stock(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => null]);

        $lotAncien = StockItem::factory()->create([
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

        $mouvement = StockMovement::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'stock_item_id' => $lotRecent->id,
            'type' => MovementType::Sortie,
            'quantite' => 5,
        ]);

        $violation = app(FifoController::class)->verifier($mouvement);

        $this->assertNotNull($violation);
        $this->assertSame($lotRecent->id, $violation->stock_item_id);
        $this->assertSame($lotAncien->id, $violation->lot_plus_ancien_stock_item_id);
        $this->assertSame(1, FifoViolation::where('stock_movement_id', $mouvement->id)->count());
    }

    public function test_no_violation_when_lots_are_picked_in_proper_order(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => null]);

        $lotAncien = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 20,
            'dlc' => now()->addDays(5),
        ]);
        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 30,
            'dlc' => now()->addDays(30),
        ]);

        // The OLDEST lot is the one actually picked: fully compliant.
        $mouvement = StockMovement::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'stock_item_id' => $lotAncien->id,
            'type' => MovementType::Sortie,
            'quantite' => 5,
        ]);

        $violation = app(FifoController::class)->verifier($mouvement);

        $this->assertNull($violation);
        $this->assertSame(0, FifoViolation::count());
    }

    public function test_no_violation_when_the_older_lot_has_zero_remaining_stock(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => null]);

        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 0,
            'dlc' => now()->addDays(5),
        ]);
        $lotRecent = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 30,
            'dlc' => now()->addDays(30),
        ]);

        $mouvement = StockMovement::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'stock_item_id' => $lotRecent->id,
            'type' => MovementType::Sortie,
            'quantite' => 5,
        ]);

        $violation = app(FifoController::class)->verifier($mouvement);

        $this->assertNull($violation, 'the older lot is exhausted: picking the newer one is the only option, not a violation');
    }

    public function test_no_violation_when_the_older_lot_belongs_to_a_different_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $companyA->id, 'supplier_id' => null]);

        // Same product id space is impossible across companies (auto-increment ids differ),
        // so this proves isolation by product_id/company_id pairing instead: an older lot
        // that happens to share the SAME product_id value is only possible if it also belongs
        // to a different company — which must never be matched.
        StockItem::factory()->create([
            'company_id' => $companyB->id,
            'product_id' => $product->id,
            'quantite_disponible' => 20,
            'dlc' => now()->addDays(1),
        ]);
        $lotRecent = StockItem::factory()->create([
            'company_id' => $companyA->id,
            'product_id' => $product->id,
            'quantite_disponible' => 30,
            'dlc' => now()->addDays(30),
        ]);

        $mouvement = StockMovement::factory()->create([
            'company_id' => $companyA->id,
            'product_id' => $product->id,
            'stock_item_id' => $lotRecent->id,
            'type' => MovementType::Sortie,
            'quantite' => 5,
        ]);

        $violation = app(FifoController::class)->verifier($mouvement);

        $this->assertNull($violation, 'an older lot belonging to a DIFFERENT company must never be matched');
    }

    public function test_no_violation_for_a_movement_without_a_stock_item_id(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => null]);

        $mouvement = StockMovement::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'stock_item_id' => null,
            'type' => MovementType::Sortie,
            'quantite' => 5,
        ]);

        $this->assertNull(app(FifoController::class)->verifier($mouvement));
    }

    public function test_no_violation_for_a_non_sortie_movement(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => null]);

        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 20,
            'dlc' => now()->addDays(1),
        ]);
        $lotRecent = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 30,
            'dlc' => now()->addDays(30),
        ]);

        $mouvement = StockMovement::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'stock_item_id' => $lotRecent->id,
            'type' => MovementType::Entree,
            'quantite' => 5,
        ]);

        $this->assertNull(app(FifoController::class)->verifier($mouvement));
    }
}
