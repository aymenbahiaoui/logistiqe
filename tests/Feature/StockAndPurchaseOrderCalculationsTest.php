<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseOrderLine;
use App\Models\StockItem;
use App\Models\StorageZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * One test per genuine business-calculation rule (per CLAUDE.md):
 * - Product::totalStockDisponible() sums quantite_disponible across every
 *   storage zone a product sits in.
 * - PurchaseOrderLine reception tracking (quantite_recue vs
 *   quantite_commandee): remaining quantity never goes negative, and full
 *   reception is correctly detected even when reception slightly overshoots
 *   what was ordered.
 */
class StockAndPurchaseOrderCalculationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_total_stock_disponible_sums_across_zones(): void
    {
        $product = Product::factory()->create();

        $zoneA = StorageZone::factory()->create(['company_id' => $product->company_id]);
        $zoneB = StorageZone::factory()->create(['company_id' => $product->company_id]);

        StockItem::factory()->create([
            'company_id' => $product->company_id,
            'product_id' => $product->id,
            'storage_zone_id' => $zoneA->id,
            'quantite_disponible' => 120.500,
        ]);
        StockItem::factory()->create([
            'company_id' => $product->company_id,
            'product_id' => $product->id,
            'storage_zone_id' => $zoneB->id,
            'quantite_disponible' => 30.250,
        ]);

        $this->assertEqualsWithDelta(150.75, (float) $product->totalStockDisponible(), 0.0001);
    }

    public function test_purchase_order_line_reception_is_tracked_correctly(): void
    {
        $line = PurchaseOrderLine::factory()->create([
            'quantite_commandee' => 100,
            'quantite_recue' => 40,
        ]);

        $this->assertSame('60.000', $line->quantiteRestante());
        $this->assertFalse($line->estEntierementRecue());

        $line->update(['quantite_recue' => 100]);
        $line->refresh();

        $this->assertSame('0.000', $line->quantiteRestante());
        $this->assertTrue($line->estEntierementRecue());
    }

    public function test_purchase_order_line_remaining_quantity_never_goes_negative_on_overshoot(): void
    {
        $line = PurchaseOrderLine::factory()->create([
            'quantite_commandee' => 50,
            'quantite_recue' => 65,
        ]);

        $this->assertSame('0.000', $line->quantiteRestante());
        $this->assertTrue($line->estEntierementRecue());
    }
}
