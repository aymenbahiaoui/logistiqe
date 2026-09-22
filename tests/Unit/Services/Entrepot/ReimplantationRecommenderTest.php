<?php

namespace Tests\Unit\Services\Entrepot;

use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockItem;
use App\Models\StorageZone;
use App\Services\Entrepot\ReimplantationRecommender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * App\Services\Entrepot\ReimplantationRecommender assembles real Eloquent
 * data (products / stock items / zones / sales) before delegating the ABC
 * classification itself to the untouched App\Services\Logistics\
 * RotationCalculator — these tests exercise the assembly + zone-fit rules
 * end to end via the database, the same posture already used by
 * tests/Feature/StockAlertGenerationTest.php for a comparable
 * Eloquent-assembling service.
 */
class ReimplantationRecommenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_classe_a_product_not_in_picking_gets_recommended_to_the_best_fit_picking_zone(): void
    {
        $company = Company::factory()->create();

        $reserve = StorageZone::factory()->create(['company_id' => $company->id, 'type' => 'reserve', 'priorite' => 0]);
        $pickingMoinsPrioritaire = StorageZone::factory()->create(['company_id' => $company->id, 'type' => 'picking', 'priorite' => 5]);
        $pickingPrioritaire = StorageZone::factory()->create(['company_id' => $company->id, 'type' => 'picking', 'priorite' => 1]);

        // 70% of the portfolio's CA => cumulative 70% <= 80% => classe A
        // (see RotationCalculator's 80/15/5 thresholds).
        $vedette = $this->creerProduit($company, 'REF-VEDETTE');
        StockItem::factory()->create(['company_id' => $company->id, 'product_id' => $vedette->id, 'storage_zone_id' => $reserve->id, 'quantite_disponible' => 100]);
        $this->creerVentes($company, $vedette, 7000);

        // The remaining 30%, just to give the portfolio a second entry.
        $petit = $this->creerProduit($company, 'REF-PETIT');
        StockItem::factory()->create(['company_id' => $company->id, 'product_id' => $petit->id, 'storage_zone_id' => $reserve->id, 'quantite_disponible' => 10]);
        $this->creerVentes($company, $petit, 3000);

        $recommandations = app(ReimplantationRecommender::class)->recommander($company);

        $recommandation = collect($recommandations)->firstWhere('productId', $vedette->id);

        $this->assertNotNull($recommandation, 'classe A product outside picking must get a recommendation');
        $this->assertSame('reimplantation', $recommandation->type);
        $this->assertSame($reserve->id, $recommandation->zoneActuelleId);
        // Among the two picking zones, the lowest `priorite` (1) must win over the other (5).
        $this->assertSame($pickingPrioritaire->id, $recommandation->zoneRecommandeeId);
        $this->assertNotSame($pickingMoinsPrioritaire->id, $recommandation->zoneRecommandeeId);
        $this->assertStringContainsString('picking', $recommandation->explication);
    }

    public function test_classe_c_product_in_picking_gets_recommended_out_to_reserve(): void
    {
        $company = Company::factory()->create();

        $picking = StorageZone::factory()->create(['company_id' => $company->id, 'type' => 'picking', 'priorite' => 0]);
        $reserveMoinsPrioritaire = StorageZone::factory()->create(['company_id' => $company->id, 'type' => 'reserve', 'priorite' => 5]);
        $reservePrioritaire = StorageZone::factory()->create(['company_id' => $company->id, 'type' => 'reserve', 'priorite' => 1]);

        $vedette = $this->creerProduit($company, 'REF-VEDETTE');
        StockItem::factory()->create(['company_id' => $company->id, 'product_id' => $vedette->id, 'storage_zone_id' => $picking->id, 'quantite_disponible' => 100]);
        $this->creerVentes($company, $vedette, 7000);

        // Sits in picking space but barely sells: with the remaining 30% of
        // CA and no dominant share of its own, its cumulative contribution
        // lands past the 95% threshold => classe C, wasting prime space.
        $traineur = $this->creerProduit($company, 'REF-TRAINEUR');
        StockItem::factory()->create(['company_id' => $company->id, 'product_id' => $traineur->id, 'storage_zone_id' => $picking->id, 'quantite_disponible' => 50]);
        $this->creerVentes($company, $traineur, 3000);

        $recommandations = app(ReimplantationRecommender::class)->recommander($company);

        $recommandation = collect($recommandations)->firstWhere('productId', $traineur->id);

        $this->assertNotNull($recommandation, 'classe C product sitting in picking must get a recommendation');
        $this->assertSame('reimplantation', $recommandation->type);
        $this->assertSame($picking->id, $recommandation->zoneActuelleId);
        $this->assertSame($reservePrioritaire->id, $recommandation->zoneRecommandeeId);
        $this->assertNotSame($reserveMoinsPrioritaire->id, $recommandation->zoneRecommandeeId);
    }

    public function test_product_already_optimally_placed_gets_no_recommendation(): void
    {
        $company = Company::factory()->create();

        $picking = StorageZone::factory()->create(['company_id' => $company->id, 'type' => 'picking', 'priorite' => 0]);
        $reserve = StorageZone::factory()->create(['company_id' => $company->id, 'type' => 'reserve', 'priorite' => 0]);

        // Classe A, already in the (only, therefore best-fit) picking zone,
        // with a fresh lot so it never trips the FIFO-priority flag either.
        $vedette = $this->creerProduit($company, 'REF-VEDETTE');
        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $vedette->id,
            'storage_zone_id' => $picking->id,
            'quantite_disponible' => 50,
            'dlc' => null,
            'created_at' => now(),
        ]);
        $this->creerVentes($company, $vedette, 7000, ventesRecentes: true);

        $petit = $this->creerProduit($company, 'REF-PETIT');
        StockItem::factory()->create(['company_id' => $company->id, 'product_id' => $petit->id, 'storage_zone_id' => $reserve->id, 'quantite_disponible' => 10]);
        $this->creerVentes($company, $petit, 3000);

        $recommandations = app(ReimplantationRecommender::class)->recommander($company);

        $recommandation = collect($recommandations)->firstWhere('productId', $vedette->id);

        $this->assertNull($recommandation, 'a classe A product already in the best-fit picking zone with a fresh lot must get no recommendation');
    }

    public function test_recommendations_are_isolated_per_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $reserveA = StorageZone::factory()->create(['company_id' => $companyA->id, 'type' => 'reserve', 'priorite' => 0]);
        $pickingB = StorageZone::factory()->create(['company_id' => $companyB->id, 'type' => 'picking', 'priorite' => 0]);

        $vedetteA = $this->creerProduit($companyA, 'REF-A');
        StockItem::factory()->create(['company_id' => $companyA->id, 'product_id' => $vedetteA->id, 'storage_zone_id' => $reserveA->id, 'quantite_disponible' => 100]);
        $this->creerVentes($companyA, $vedetteA, 7000);

        $petitA = $this->creerProduit($companyA, 'REF-A-PETIT');
        StockItem::factory()->create(['company_id' => $companyA->id, 'product_id' => $petitA->id, 'storage_zone_id' => $reserveA->id, 'quantite_disponible' => 10]);
        $this->creerVentes($companyA, $petitA, 3000);

        $vedetteB = $this->creerProduit($companyB, 'REF-B');
        StockItem::factory()->create(['company_id' => $companyB->id, 'product_id' => $vedetteB->id, 'storage_zone_id' => $pickingB->id, 'quantite_disponible' => 100]);

        $recommandationsA = app(ReimplantationRecommender::class)->recommander($companyA);

        $this->assertTrue(collect($recommandationsA)->every(fn ($r) => in_array($r->productId, [$vedetteA->id, $petitA->id], true)), 'company A recommendations must never reference company B products');
    }

    private function creerProduit(Company $company, string $reference): Product
    {
        return Product::factory()->create([
            'company_id' => $company->id,
            'reference' => $reference,
            'actif' => true,
            'supplier_id' => null,
        ]);
    }

    private function creerVentes(Company $company, Product $product, float $montantTotal, bool $ventesRecentes = false): void
    {
        $jours = $ventesRecentes ? 5 : 40;

        for ($i = 1; $i <= $jours; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 1,
                'montant' => $montantTotal / $jours,
            ]);
        }
    }
}
