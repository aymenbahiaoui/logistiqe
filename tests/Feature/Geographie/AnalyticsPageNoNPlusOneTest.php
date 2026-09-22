<?php

namespace Tests\Feature\Geographie;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Geographie\GeographieAnalysisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Mirrors tests\Feature\Executive\ExecutiveSummaryServiceTest's own
 * "do not scale their query count" precedent: App\Services\Geographie\
 * GeographieAnalysisService fetches everything it needs in a small, FIXED
 * number of grouped queries (sales, deliveries) and only loops in plain PHP
 * afterward — the query count on a cache miss must not grow with the
 * number of zones/customers/sales.
 */
class AnalyticsPageNoNPlusOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_analyser_does_not_scale_its_query_count_with_the_number_of_zones(): void
    {
        $petiteEntreprise = Company::factory()->create();
        $this->seedZones($petiteEntreprise, 2, 3);

        $grandeEntreprise = Company::factory()->create();
        $this->seedZones($grandeEntreprise, 15, 8);

        $service = app(GeographieAnalysisService::class);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $service->analyser($petiteEntreprise->id);
        $requetesPetite = count(DB::getQueryLog());

        DB::flushQueryLog();
        $service->analyser($grandeEntreprise->id);
        $requetesGrande = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($requetesPetite, $requetesGrande);
    }

    private function seedZones(Company $company, int $nombreZones, int $ventesParZone): void
    {
        $product = Product::factory()->create(['company_id' => $company->id]);

        for ($i = 0; $i < $nombreZones; $i++) {
            $customer = Customer::factory()->create([
                'company_id' => $company->id,
                'ville' => "Ville{$i}",
                'zone' => '',
            ]);

            for ($v = 0; $v < $ventesParZone; $v++) {
                Sale::factory()->create([
                    'company_id' => $company->id,
                    'product_id' => $product->id,
                    'customer_id' => $customer->id,
                    'ville' => "Ville{$i}",
                    'zone' => '',
                    'date_vente' => now()->subDays($v + 1)->toDateString(),
                ]);
            }
        }
    }
}
