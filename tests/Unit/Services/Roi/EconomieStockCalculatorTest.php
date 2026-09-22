<?php

namespace Tests\Unit\Services\Roi;

use App\Enums\StockClassificationStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\RoiStockBaseline;
use App\Models\StockClassification;
use App\Models\StockItem;
use App\Models\StorageZone;
use App\Services\Logistics\Confidence;
use App\Services\Roi\EconomieStockCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EconomieStockCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_call_only_captures_the_reference_and_counts_no_gain_yet(): void
    {
        [$company, $product, $zone] = $this->creerContexte();
        $this->creerStockSurstock($company, $product, $zone, 1000.0);

        $gains = (new EconomieStockCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
        $this->assertDatabaseCount('roi_stock_baselines', 1);
        $baseline = RoiStockBaseline::first();
        $this->assertSame(Confidence::Faible->value, $baseline->confiance);
    }

    public function test_a_genuine_reduction_in_surstock_value_is_counted(): void
    {
        [$company, $product, $zone] = $this->creerContexte();
        $item = $this->creerStockSurstock($company, $product, $zone, 1000.0);

        // Premier appel : capture la référence (1000 unités x prix d'achat).
        (new EconomieStockCalculator())->calculer($company->id, CarbonImmutable::now());

        // Le stock en surstock diminue réellement (toujours classé Surstock).
        $item->update(['quantite_disponible' => 400.0]);

        $gains = (new EconomieStockCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertCount(1, $gains);
        $this->assertGreaterThan(0.0, $gains[0]->montantDh);
    }

    public function test_a_reduction_caused_by_a_stockout_is_never_counted_as_savings(): void
    {
        [$company, $product, $zone] = $this->creerContexte();
        $item = $this->creerStockSurstock($company, $product, $zone, 1000.0);
        $classification = StockClassification::where('company_id', $company->id)->where('product_id', $product->id)->first();

        (new EconomieStockCalculator())->calculer($company->id, CarbonImmutable::now());

        // Le produit tombe en RUPTURE (pas un désengorgement volontaire) :
        // le stock a bien baissé, mais ce n'est jamais une économie.
        $item->update(['quantite_disponible' => 0.0]);
        $classification->update(['statut' => StockClassificationStatus::RisqueRupture]);

        $gains = (new EconomieStockCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }

    /**
     * @return array{0: Company, 1: Product, 2: StorageZone}
     */
    private function creerContexte(): array
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subDays(90)]);
        $product = Product::factory()->create(['company_id' => $company->id, 'prix_achat' => 50.0]);
        $zone = StorageZone::factory()->create(['company_id' => $company->id]);

        return [$company, $product, $zone];
    }

    private function creerStockSurstock(Company $company, Product $product, StorageZone $zone, float $quantite): StockItem
    {
        $item = StockItem::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'storage_zone_id' => $zone->id,
            'quantite_disponible' => $quantite,
            'quantite_reservee' => 0,
        ]);

        StockClassification::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'statut' => StockClassificationStatus::Surstock,
            'raison' => 'Test',
            'action_recommandee' => 'Test',
            'echeance' => null,
            'quantite_suggeree' => null,
            'fournisseur_suggere_id' => null,
            'cout_estime' => null,
            'confiance' => Confidence::Elevee->value,
            'calcule_le' => now(),
        ]);

        return $item;
    }
}
