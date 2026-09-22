<?php

namespace Tests\Feature\Geographie;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * `geographie_zone` alert integration — mirrors the proof pattern already
 * established by tests/Feature/Dlc/DlcAlertGenerationTest.php and
 * tests/Feature/Entrepot/EntrepotAlertGenerationTest.php: creation via the
 * real `geographie:analyser` command, plus AlertEngine's auto-resolution
 * when the underlying situation genuinely improves (a full-sweep alert
 * type, like StockAlertGenerator — see GeographieAlertGenerator's docblock
 * for why this is NOT append-only like ForecastGapAlertGenerator).
 */
class GeographieAlertGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_zone_crossing_the_dependency_threshold_creates_an_alert(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        // 90% of CA on one zone, comfortably clearing the default 40% bar —
        // spread across 5 customers (not 1): a real dependency zone has
        // several customers, which also keeps ZoneAnalyzer's confidence
        // above Faible (its own rule: Faible below 5 active clients) so
        // this test exercises the materiality gate's intended pass-through
        // for a genuinely important, genuinely confident situation.
        for ($i = 0; $i < 5; $i++) {
            $this->creerVente($company, $product, 'Casablanca', 1800);
        }
        $this->creerVente($company, $product, 'Tanger', 1000);

        $this->artisan('geographie:analyser', ['--company' => $company->id])->assertExitCode(0);

        $alerte = Alert::where('company_id', $company->id)
            ->where('type', 'geographie_zone')
            ->where('titre', 'Zone Casablanca')
            ->firstOrFail();

        $this->assertSame(AlertLevel::Vigilance, $alerte->niveau);
        $this->assertSame(AlertStatus::Ouverte, $alerte->statut);
        $this->assertStringContainsString('Casablanca', $alerte->explication);
    }

    public function test_no_zone_clearing_any_threshold_creates_no_alert(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        // Three roughly equal zones — none dominant, none in decline.
        $this->creerVente($company, $product, 'Casablanca', 3400);
        $this->creerVente($company, $product, 'Rabat', 3300);
        $this->creerVente($company, $product, 'Tanger', 3300);

        $this->artisan('geographie:analyser', ['--company' => $company->id])->assertExitCode(0);

        $this->assertSame(0, Alert::where('company_id', $company->id)->where('type', 'geographie_zone')->count());
    }

    public function test_alert_auto_resolves_once_the_dependency_is_genuinely_diluted(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        for ($i = 0; $i < 5; $i++) {
            $this->creerVente($company, $product, 'Casablanca', 1800);
        }
        $this->creerVente($company, $product, 'Tanger', 1000);

        $this->artisan('geographie:analyser', ['--company' => $company->id])->assertExitCode(0);

        $alerte = Alert::where('company_id', $company->id)->where('type', 'geographie_zone')->firstOrFail();
        $this->assertSame(AlertStatus::Ouverte, $alerte->statut);

        // Dilute Casablanca's share well under 40% with a large Tanger sale.
        $this->creerVente($company, $product, 'Tanger', 50000);

        $this->artisan('geographie:analyser', ['--company' => $company->id])->assertExitCode(0);

        $alerte->refresh();
        $this->assertSame(AlertStatus::Traitee, $alerte->statut);
    }

    private function creerVente(Company $company, Product $product, string $ville, float $montant): void
    {
        $customer = Customer::factory()->create(['company_id' => $company->id, 'ville' => $ville, 'zone' => '']);

        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'ville' => $ville,
            'zone' => '',
            'date_vente' => now()->subDays(5)->toDateString(),
            'montant' => $montant,
        ]);
    }
}
