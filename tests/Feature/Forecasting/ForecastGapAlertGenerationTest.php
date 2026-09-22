<?php

namespace Tests\Feature\Forecasting;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Agent Prévision's second AlertGenerator (App\Services\Alerts\Generators\
 * ForecastGapAlertGenerator, wired into App\Console\Commands\
 * EvaluateForecastGapsCommand) — mirrors the proof pattern already
 * established by tests/Feature/Dlc/DlcAlertGenerationTest.php and
 * tests/Feature/Entrepot/EntrepotAlertGenerationTest.php, plus a dedicated
 * regression test for the perimeter-scoping requirement this generator's
 * docblock explains at length (see ForecastGapAlertGenerator).
 */
class ForecastGapAlertGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_gap_clearing_the_threshold_creates_an_ecart_prevision_alert(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        $this->creerEtEvaluerUnEcart($company, $product, prevu: 100.0, realise: 70.0); // -30%: clears the 20% threshold but under double it (40%)

        $alerte = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_prevision')
            ->where('type', 'ecart_prevision')
            ->firstOrFail();

        $this->assertSame(AlertLevel::Vigilance, $alerte->niveau);
        $this->assertSame(AlertStatus::Ouverte, $alerte->statut);
        $this->assertStringContainsString($product->designation, $alerte->titre);
        $this->assertNotNull($alerte->action_recommandee);
    }

    public function test_a_gap_below_the_threshold_creates_no_alert(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        $this->creerEtEvaluerUnEcart($company, $product, prevu: 100.0, realise: 95.0); // -5%, under threshold

        $this->assertSame(0, Alert::where('company_id', $company->id)->where('type', 'ecart_prevision')->count());
    }

    public function test_a_gap_at_double_the_threshold_is_action_requise(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        $this->creerEtEvaluerUnEcart($company, $product, prevu: 100.0, realise: 40.0); // -60%, >= 2x default threshold

        $alerte = Alert::where('company_id', $company->id)->where('type', 'ecart_prevision')->firstOrFail();

        $this->assertSame(AlertLevel::ActionRequise, $alerte->niveau);
    }

    /**
     * The exact bug ForecastGapAlertGenerator's docblock is written to
     * prevent: evaluating a LATER, unrelated snapshot in a second run must
     * never auto-resolve an earlier ecart_prevision alert just because that
     * earlier alert's snapshot id wasn't part of this run's small batch.
     */
    public function test_evaluating_a_later_unrelated_snapshot_never_auto_resolves_an_earlier_alert(): void
    {
        $company = Company::factory()->create();
        $productX = Product::factory()->create(['company_id' => $company->id, 'reference' => 'REF-X']);
        $productY = Product::factory()->create(['company_id' => $company->id, 'reference' => 'REF-Y']);

        $this->creerEtEvaluerUnEcart($company, $productX, prevu: 100.0, realise: 50.0);
        $alerteX = Alert::where('company_id', $company->id)
            ->where('type', 'ecart_prevision')
            ->where('alertable_id', ForecastSnapshot::where('product_id', $productX->id)->firstOrFail()->id)
            ->firstOrFail();
        $this->assertSame(AlertStatus::Ouverte, $alerteX->statut);

        // A second, later run evaluates a DIFFERENT product's snapshot.
        $this->creerEtEvaluerUnEcart($company, $productY, prevu: 100.0, realise: 50.0);

        $alerteX->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alerteX->statut, 'Une alerte plus ancienne, hors périmètre de ce run, ne doit jamais être résolue automatiquement.');
    }

    /**
     * @param  float  $prevu  quantite_prevue on the snapshot.
     * @param  float  $realise  Total Sale quantity summed over the snapshot's period.
     */
    private function creerEtEvaluerUnEcart(Company $company, Product $product, float $prevu, float $realise): void
    {
        $periodeDebut = now()->subDays(40)->startOfDay();
        $periodeFin = now()->subDays(11)->startOfDay();

        ForecastSnapshot::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'periode_debut' => $periodeDebut->toDateString(),
            'periode_fin' => $periodeFin->toDateString(),
            'horizon_jours' => 30,
            'quantite_prevue' => $prevu,
            'evalue_le' => null,
        ]);

        Sale::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'date_vente' => $periodeDebut->copy()->addDays(5)->toDateString(),
            'quantite' => $realise,
        ]);

        $this->artisan('forecast:evaluer-ecarts', ['--company' => $company->id])->assertExitCode(0);
    }
}
