<?php

namespace Tests\Feature;

use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Forecast;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RunForecastCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Re-running forecast:run on an ongoing stockout risk (nothing changed
     * about the underlying stock/sales) must update the SAME open alert in
     * place rather than create a second one — per CLAUDE.md's general
     * idempotency expectation and this feature's explicit upsert
     * requirement (see App\Services\Alerts\AlertEngine).
     */
    public function test_alert_upsert_does_not_duplicate_on_a_second_run_for_the_same_ongoing_risk(): void
    {
        $company = Company::factory()->create();
        [$product] = $this->creerProduitEnRisqueDeRupture($company);

        $this->artisan('forecast:run', ['--company' => $company->id])->assertExitCode(0);

        $alertesApresPremierRun = Alert::where('company_id', $company->id)
            ->where('type', 'risque_rupture')
            ->where('alertable_type', Product::class)
            ->where('alertable_id', $product->id)
            ->where('statut', AlertStatus::Ouverte)
            ->get();

        $this->assertCount(1, $alertesApresPremierRun);

        $this->artisan('forecast:run', ['--company' => $company->id])->assertExitCode(0);

        $alertesApresSecondRun = Alert::where('company_id', $company->id)
            ->where('type', 'risque_rupture')
            ->where('alertable_type', Product::class)
            ->where('alertable_id', $product->id)
            ->where('statut', AlertStatus::Ouverte)
            ->get();

        $this->assertCount(1, $alertesApresSecondRun);
        $this->assertSame($alertesApresPremierRun->first()->id, $alertesApresSecondRun->first()->id);
    }

    /**
     * The stockout-risk alert generated matches the exact French phrasing
     * style required by the feature, with an "action requise" level since
     * the estimated stockout is well within 30 days.
     */
    public function test_stockout_risk_alert_has_the_expected_level_and_phrasing(): void
    {
        $company = Company::factory()->create();
        $this->creerProduitEnRisqueDeRupture($company);

        $this->artisan('forecast:run', ['--company' => $company->id]);

        $alerte = Alert::where('company_id', $company->id)->where('type', 'risque_rupture')->firstOrFail();

        $this->assertSame('action_requise', $alerte->niveau->value);
        $this->assertStringContainsString('Risque de rupture dans', $alerte->explication);
        $this->assertStringContainsString('Commande recommandée', $alerte->explication);
        $this->assertStringContainsString('Commander', $alerte->action_recommandee);
        $this->assertSame('agent_prevision', $alerte->agent_emetteur);
    }

    /**
     * The most critical test for this command per CLAUDE.md's multi-tenant
     * isolation rule: forecast:run --company=A must never write a Forecast
     * or Alert row for company B, even when B has its own, independently
     * at-risk product in the same run window.
     */
    public function test_running_for_one_company_never_touches_another_companys_data(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $this->creerProduitEnRisqueDeRupture($companyA);
        $this->creerProduitEnRisqueDeRupture($companyB);

        $this->artisan('forecast:run', ['--company' => $companyA->id])->assertExitCode(0);

        $this->assertGreaterThan(0, Forecast::where('company_id', $companyA->id)->count());
        $this->assertSame(0, Forecast::where('company_id', $companyB->id)->count());

        $this->assertGreaterThan(0, Alert::where('company_id', $companyA->id)->count());
        $this->assertSame(0, Alert::where('company_id', $companyB->id)->count());
    }

    /**
     * @return array{0: Product}
     */
    private function creerProduitEnRisqueDeRupture(Company $company): array
    {
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'actif' => true,
            'supplier_id' => null,
        ]);

        StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 50,
        ]);

        // 40 days of steady sales (10 units/day) ending yesterday: enough
        // calendar history for SalesVelocityCalculator's nominal mode
        // (>= 30 days), giving a retained velocity of ~10 units/day against
        // only 50 units of stock — a stockout well within the 90-day
        // alerting horizon (and within 30 days, for the "action requise"
        // level test).
        for ($i = 1; $i <= 40; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 10,
            ]);
        }

        return [$product];
    }
}
