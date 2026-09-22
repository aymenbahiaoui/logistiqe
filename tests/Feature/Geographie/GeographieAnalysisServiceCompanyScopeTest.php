<?php

namespace Tests\Feature\Geographie;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Geographie\GeographieAnalysisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Extends the CompanyScope isolation pattern from CompanyScopeTest.php /
 * SalesTargetCompanyScopeTest.php onto App\Services\Geographie\
 * GeographieAnalysisService — a cross-tenant leak of one company's zone
 * breakdown into another's would be a critical bug per CLAUDE.md.
 */
class GeographieAnalysisServiceCompanyScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_companys_analysis_never_includes_another_companys_sales(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $productA = Product::factory()->create(['company_id' => $companyA->id]);
        $customerA = Customer::factory()->create(['company_id' => $companyA->id, 'ville' => 'Casablanca', 'zone' => '']);
        Sale::factory()->create([
            'company_id' => $companyA->id,
            'product_id' => $productA->id,
            'customer_id' => $customerA->id,
            'ville' => 'Casablanca',
            'zone' => '',
            'date_vente' => now()->subDays(5)->toDateString(),
            'montant' => 10000,
        ]);

        $productB = Product::factory()->create(['company_id' => $companyB->id]);
        $customerB = Customer::factory()->create(['company_id' => $companyB->id, 'ville' => 'Tanger', 'zone' => '']);
        Sale::factory()->create([
            'company_id' => $companyB->id,
            'product_id' => $productB->id,
            'customer_id' => $customerB->id,
            'ville' => 'Tanger',
            'zone' => '',
            'date_vente' => now()->subDays(5)->toDateString(),
            'montant' => 500000,
        ]);

        $service = app(GeographieAnalysisService::class);
        $analyseA = $service->analyser($companyA->id);

        $zones = array_map(fn ($z) => $z->zone, $analyseA->zones);

        $this->assertContains('Casablanca', $zones);
        $this->assertNotContains('Tanger', $zones);
        $this->assertEqualsWithDelta(10000.0, $analyseA->caTotal, 0.01, 'Company A\'s total CA must never include company B\'s much larger sale.');
    }
}
