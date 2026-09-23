<?php

namespace Tests\Feature\Console;

use App\Models\Company;
use App\Models\DlcRiskAssessment;
use App\Models\Forecast;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockItem;
use App\Services\Narrative\NarrativeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) — a
 * suspended company must consume neither nightly compute nor IA calls. This
 * checks a representative sample of the 7 nightly commands (the plain
 * `Company::whereNull('suspended_at')` swap, and the one structurally
 * different case, RecalculateDlcCommand), plus NarrativeService's own gate
 * — the other 5 commands share the exact same one-line pattern as
 * RunForecastCommand, verified by direct code review rather than repeated
 * here.
 */
class SuspendedCompanySkipsAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_forecast_run_skips_a_suspended_company_when_no_company_option_is_given(): void
    {
        $companySuspendue = Company::factory()->create(['suspended_at' => now()]);
        $companyActive = Company::factory()->create(['suspended_at' => null]);

        $produitSuspendu = Product::factory()->create(['company_id' => $companySuspendue->id, 'actif' => true, 'supplier_id' => null]);
        $produitActif = Product::factory()->create(['company_id' => $companyActive->id, 'actif' => true, 'supplier_id' => null]);

        foreach ([$produitSuspendu, $produitActif] as $produit) {
            StockItem::factory()->create([
                'company_id' => $produit->company_id,
                'product_id' => $produit->id,
                'quantite_disponible' => 50,
            ]);

            for ($i = 1; $i <= 40; $i++) {
                Sale::factory()->create([
                    'company_id' => $produit->company_id,
                    'product_id' => $produit->id,
                    'date_vente' => now()->subDays($i)->toDateString(),
                    'quantite' => 10,
                ]);
            }
        }

        Artisan::call('forecast:run');

        $this->assertSame(0, Forecast::where('company_id', $companySuspendue->id)->count());
        $this->assertGreaterThan(0, Forecast::where('company_id', $companyActive->id)->count());
    }

    public function test_recalculer_dlc_skips_a_suspended_company_when_no_company_option_is_given(): void
    {
        $companySuspendue = Company::factory()->create(['suspended_at' => now()]);
        $companyActive = Company::factory()->create(['suspended_at' => null]);

        $produitSuspendu = Product::factory()->create(['company_id' => $companySuspendue->id, 'perissable' => true, 'duree_vie_jours' => 30]);
        $produitActif = Product::factory()->create(['company_id' => $companyActive->id, 'perissable' => true, 'duree_vie_jours' => 30]);

        foreach ([$produitSuspendu, $produitActif] as $produit) {
            StockItem::factory()->create([
                'company_id' => $produit->company_id,
                'product_id' => $produit->id,
                'quantite_disponible' => 50,
                'dlc' => now()->addDays(3),
            ]);
        }

        Artisan::call('dlc:recalculer');

        $this->assertSame(0, DlcRiskAssessment::where('company_id', $companySuspendue->id)->count());
        $this->assertGreaterThan(0, DlcRiskAssessment::where('company_id', $companyActive->id)->count());
    }

    public function test_narrative_service_never_calls_the_llm_or_logs_an_attempt_for_a_suspended_company(): void
    {
        $company = Company::factory()->create(['suspended_at' => now(), 'plan' => \App\Enums\Plan::Business->value]);

        $texte = app(NarrativeService::class)->raconter(
            $company->id,
            'executif',
            ['fait' => 'valeur'],
            fn () => 'Phrase de repli.',
        );

        $this->assertSame('Phrase de repli.', $texte);
        $this->assertSame(0, \App\Models\NarrativeUsageLog::where('company_id', $company->id)->count());
    }
}
