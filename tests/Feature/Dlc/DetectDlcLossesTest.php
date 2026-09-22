<?php

namespace Tests\Feature\Dlc;

use App\Jobs\DetectDlcLosses;
use App\Models\Company;
use App\Models\DlcLossHistoryEntry;
use App\Models\Product;
use App\Models\StockItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * App\Jobs\DetectDlcLosses — the real monthly loss-detection sweep that
 * closes the Prompt 9 "pertes DLC évitées" gap. Covers: a genuinely expired
 * lot with stock on hand is counted; a lot already counted once is never
 * counted again on a later run (the `stock_items.perte_dlc_constatee_le`
 * dedup mechanism); a lot that isn't actually expired, or has nothing left,
 * is never counted.
 */
class DetectDlcLossesTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_expired_lot_with_stock_on_hand_is_counted_as_a_loss(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'prix_achat' => 15.0]);
        $lot = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 40,
            'dlc' => now()->subDays(3)->toDateString(),
        ]);

        DetectDlcLosses::dispatchSync($company->id);

        $ligne = DlcLossHistoryEntry::where('company_id', $company->id)
            ->whereDate('mois', now()->startOfMonth()->toDateString())
            ->firstOrFail();

        $this->assertEqualsWithDelta(600.0, (float) $ligne->valeur_reellement_perdue, 0.01); // 40 * 15
        $this->assertNotNull($lot->fresh()->perte_dlc_constatee_le);
    }

    public function test_a_lot_already_counted_is_never_double_counted_on_a_later_run(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'prix_achat' => 15.0]);
        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 40,
            'dlc' => now()->subDays(3)->toDateString(),
        ]);

        DetectDlcLosses::dispatchSync($company->id);
        DetectDlcLosses::dispatchSync($company->id);
        DetectDlcLosses::dispatchSync($company->id);

        $ligne = DlcLossHistoryEntry::where('company_id', $company->id)
            ->whereDate('mois', now()->startOfMonth()->toDateString())
            ->firstOrFail();

        $this->assertEqualsWithDelta(600.0, (float) $ligne->valeur_reellement_perdue, 0.01);
    }

    public function test_a_lot_not_yet_expired_is_not_counted(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'prix_achat' => 15.0]);
        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 40,
            'dlc' => now()->addDays(3)->toDateString(),
        ]);

        DetectDlcLosses::dispatchSync($company->id);

        $this->assertDatabaseCount('dlc_loss_history', 0);
    }

    public function test_an_expired_lot_with_nothing_left_in_stock_is_not_counted(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'prix_achat' => 15.0]);
        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 0,
            'dlc' => now()->subDays(3)->toDateString(),
        ]);

        DetectDlcLosses::dispatchSync($company->id);

        $this->assertDatabaseCount('dlc_loss_history', 0);
    }

    public function test_a_second_newly_expired_lot_accumulates_onto_the_same_months_row(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'prix_achat' => 10.0]);
        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 10,
            'dlc' => now()->subDays(3)->toDateString(),
        ]);

        DetectDlcLosses::dispatchSync($company->id);

        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 20,
            'dlc' => now()->subDays(1)->toDateString(),
        ]);

        DetectDlcLosses::dispatchSync($company->id);

        $ligne = DlcLossHistoryEntry::where('company_id', $company->id)
            ->whereDate('mois', now()->startOfMonth()->toDateString())
            ->firstOrFail();

        // (10 * 10) + (20 * 10) = 300, accumulated across two separate runs.
        $this->assertEqualsWithDelta(300.0, (float) $ligne->valeur_reellement_perdue, 0.01);
        $this->assertDatabaseCount('dlc_loss_history', 1);
    }
}
