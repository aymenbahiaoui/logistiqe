<?php

namespace Tests\Feature\Executive;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Enums\StockClassificationStatus;
use App\Jobs\RecalculateStockClassification;
use App\Models\Alert;
use App\Models\AlertHistoryEntry;
use App\Models\Company;
use App\Models\DlcLossHistoryEntry;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockClassification;
use App\Models\StockItem;
use App\Services\Executive\ExecutiveSummaryService;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExecutiveSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_chiffre_affaires_periode_sums_sales_in_the_trailing_30_days_and_compares_to_the_prior_window(): void
    {
        $company = Company::factory()->create();

        // Current 30-day window: today (day offset 0) through 29 days ago.
        $this->creerVente($company, now()->toDateString(), 1000.0);
        $this->creerVente($company, now()->subDays(29)->toDateString(), 500.0);

        // Prior 30-day window: 30 through 59 days ago.
        $this->creerVente($company, now()->subDays(30)->toDateString(), 300.0);
        $this->creerVente($company, now()->subDays(59)->toDateString(), 200.0);

        // Outside both windows entirely — must not be counted anywhere.
        $this->creerVente($company, now()->subDays(90)->toDateString(), 99999.0);

        $service = app(ExecutiveSummaryService::class);
        $ca = $service->chiffreAffairesPeriode($company->id);

        $this->assertSame('chiffre_affaires', $ca->cle);
        $this->assertEqualsWithDelta(1500.0, $ca->comparaison->valeur, 0.01);
        $this->assertEqualsWithDelta(500.0, $ca->comparaison->valeurPrecedente, 0.01);
        $this->assertSame('hausse', $ca->comparaison->sens);
    }

    public function test_taux_de_rupture_et_de_surstock_reflect_the_current_classification_snapshot_with_no_historical_baseline(): void
    {
        $company = Company::factory()->create();

        $enRupture = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);
        $enSurstock = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);
        $normal1 = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);
        $normal2 = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);
        // Inactive products must not count toward the denominator.
        Product::factory()->create(['company_id' => $company->id, 'actif' => false]);

        $this->creerClassification($company, $enRupture, StockClassificationStatus::RisqueRupture);
        $this->creerClassification($company, $enSurstock, StockClassificationStatus::Surstock);
        $this->creerClassification($company, $normal1, StockClassificationStatus::StockNormal);
        $this->creerClassification($company, $normal2, StockClassificationStatus::StockNormal);

        $resume = app(ExecutiveSummaryService::class)->resumer($company->id);

        $tauxRupture = $this->kpiParCle($resume, 'taux_rupture');
        $tauxSurstock = $this->kpiParCle($resume, 'taux_surstock');

        $this->assertEqualsWithDelta(25.0, $tauxRupture->comparaison->valeur, 0.01);
        $this->assertEqualsWithDelta(25.0, $tauxSurstock->comparaison->valeur, 0.01);

        // No historical stock_classifications snapshot exists (upsert-latest
        // table) — the comparison must be honestly reported as unavailable,
        // never a fabricated 'stable'.
        $this->assertSame('indisponible', $tauxRupture->comparaison->sens);
        $this->assertNull($tauxRupture->comparaison->valeurPrecedente);
        $this->assertSame('indisponible', $tauxSurstock->comparaison->sens);
    }

    public function test_rotation_et_couverture_moyennes_do_not_scale_their_query_count_with_the_number_of_products(): void
    {
        $petiteEntreprise = Company::factory()->create();
        $this->seedPortefeuille($petiteEntreprise, 2);

        $grandeEntreprise = Company::factory()->create();
        $this->seedPortefeuille($grandeEntreprise, 12);

        $service = app(ExecutiveSummaryService::class);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $service->resumer($petiteEntreprise->id);
        $requetesPetite = count(DB::getQueryLog());

        DB::flushQueryLog();
        $service->resumer($grandeEntreprise->id);
        $requetesGrande = count(DB::getQueryLog());
        DB::disableQueryLog();

        // The whole point of the batch design (grouped queries + pure-PHP
        // calculator loops) is that query count is INDEPENDENT of portfolio
        // size — 12 products must not issue more queries than 2 products.
        $this->assertSame($requetesPetite, $requetesGrande);
    }

    public function test_pertes_dlc_evitees_counts_resolved_dlc_alerts_in_period_and_reports_a_traceable_zero_montant(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $alerteDansLaPeriode = Alert::factory()->create([
            'company_id' => $company->id,
            'type' => StockClassificationStatus::DlcProche->value,
            'agent_emetteur' => 'agent_stock',
            'alertable_type' => Product::class,
            'alertable_id' => $product->id,
            'statut' => AlertStatus::Traitee,
        ]);
        AlertHistoryEntry::create([
            'alert_id' => $alerteDansLaPeriode->id,
            'evenement' => 'resolue_automatiquement',
            'donnees' => null,
            'survenu_le' => now()->subDays(5),
        ]);

        $alerteHorsPeriode = Alert::factory()->create([
            'company_id' => $company->id,
            'type' => StockClassificationStatus::DlcProche->value,
            'agent_emetteur' => 'agent_stock',
            'alertable_type' => Product::class,
            'alertable_id' => $product->id,
            'statut' => AlertStatus::Traitee,
        ]);
        AlertHistoryEntry::create([
            'alert_id' => $alerteHorsPeriode->id,
            'evenement' => 'resolue_automatiquement',
            'donnees' => null,
            'survenu_le' => now()->subDays(40),
        ]);

        $resume = app(ExecutiveSummaryService::class)->resumer($company->id);

        $this->assertSame(1, $resume->pertesDlcEvitees->nombreAlertesResolues);
        // No App\Models\DlcLossHistoryEntry rows exist for this company at
        // all (the nightly App\Console\Commands\RecalculateDlcCommand sweep
        // never ran) — 0.0 here is honest "no data yet", not a hardcoded
        // placeholder. See the next test for the real, non-zero path.
        $this->assertSame(0.0, $resume->pertesDlcEvitees->montant);
    }

    /**
     * The real path: with genuine App\Models\DlcLossHistoryEntry rows seeded
     * (as App\Console\Commands\RecalculateDlcCommand / App\Jobs\
     * DetectDlcLosses would produce), "pertes DLC évitées" now returns a
     * real, non-hardcoded, non-zero value — closing the gap the previous
     * test's era left behind.
     */
    public function test_pertes_dlc_evitees_returns_a_real_nonzero_value_from_seeded_loss_history(): void
    {
        $company = Company::factory()->create();

        DlcLossHistoryEntry::create([
            'company_id' => $company->id,
            'mois' => now()->startOfMonth()->toDateString(),
            'valeur_a_risque_detectee' => 5000.0,
            'valeur_reellement_perdue' => 1200.0,
        ]);

        $resume = app(ExecutiveSummaryService::class)->resumer($company->id);

        // 5000 - 1200 = 3800, a genuine "avoided loss" figure.
        $this->assertEqualsWithDelta(3800.0, $resume->pertesDlcEvitees->montant, 0.01);
    }

    public function test_top_alertes_are_ordered_by_echeance_ascending_then_impact_financier_descending(): void
    {
        $company = Company::factory()->create();

        $loinEtCher = $this->creerAlerteActionRequise($company, now()->addDays(10), ['coutEstime' => 1000.0]);
        $procheEtMoinsCher = $this->creerAlerteActionRequise($company, now()->addDays(5), ['coutEstime' => 500.0]);
        $procheEtCher = $this->creerAlerteActionRequise($company, now()->addDays(5), ['coutEstime' => 2000.0]);

        // Controls that must NOT appear in the top list.
        $this->creerAlerteActionRequise($company, now()->addDays(1), ['coutEstime' => 9999.0], niveau: AlertLevel::Vigilance);
        $this->creerAlerteActionRequise($company, now()->addDays(1), ['coutEstime' => 9999.0], statut: AlertStatus::Traitee);
        $this->creerAlerteActionRequise($company, now()->addDays(1), ['coutEstime' => 9999.0], reporteeJusquAu: now()->addDays(3));

        $resume = app(ExecutiveSummaryService::class)->resumer($company->id);

        $this->assertSame(
            [$procheEtCher->id, $procheEtMoinsCher->id, $loinEtCher->id],
            array_map(fn ($a) => $a->id, $resume->topAlertes),
        );
    }

    public function test_resumer_is_served_from_cache_until_the_version_is_bumped(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);
        $this->creerClassification($company, $product, StockClassificationStatus::StockNormal);

        $service = app(ExecutiveSummaryService::class);

        $premier = $service->resumer($company->id);
        $this->assertEqualsWithDelta(0.0, $this->kpiParCle($premier, 'taux_rupture')->comparaison->valeur, 0.01);

        // Mutate underlying data WITHOUT bumping the version.
        $product->stockClassification->update(['statut' => StockClassificationStatus::RisqueRupture->value]);

        $second = $service->resumer($company->id);
        $this->assertEqualsWithDelta(
            0.0,
            $this->kpiParCle($second, 'taux_rupture')->comparaison->valeur,
            0.01,
            'A second call before invalidation must still be served from cache, ignoring the mutation.',
        );

        app(ExecutiveSummaryCacheVersion::class)->invalider($company->id);

        $troisieme = $service->resumer($company->id);
        $this->assertEqualsWithDelta(
            100.0,
            $this->kpiParCle($troisieme, 'taux_rupture')->comparaison->valeur,
            0.01,
            'After invalidation, the résumé must be recomputed and reflect the mutation.',
        );
    }

    public function test_cache_is_invalidated_after_recalculate_stock_classification_completes(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true, 'supplier_id' => null]);
        StockItem::factory()->create(['company_id' => $company->id, 'product_id' => $product->id, 'quantite_disponible' => 500]);

        for ($i = 1; $i <= 10; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 2,
            ]);
        }

        $cacheVersion = app(ExecutiveSummaryCacheVersion::class);
        $avant = $cacheVersion->version($company->id);

        app()->call([new RecalculateStockClassification($company->id), 'handle']);

        $this->assertGreaterThan($avant, $cacheVersion->version($company->id));
    }

    public function test_cache_is_invalidated_after_run_forecast_command_completes(): void
    {
        $company = Company::factory()->create();
        Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        $cacheVersion = app(ExecutiveSummaryCacheVersion::class);
        $avant = $cacheVersion->version($company->id);

        $this->artisan('forecast:run', ['--company' => $company->id])->assertExitCode(0);

        $this->assertGreaterThan($avant, $cacheVersion->version($company->id));
    }

    private function creerVente(Company $company, string $date, float $montant): Sale
    {
        return Sale::factory()->create([
            'company_id' => $company->id,
            'date_vente' => $date,
            'quantite' => 1,
            'montant' => $montant,
        ]);
    }

    private function creerClassification(Company $company, Product $product, StockClassificationStatus $statut): StockClassification
    {
        return StockClassification::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'statut' => $statut->value,
            'raison' => 'Test.',
            'action_recommandee' => 'Test.',
            'echeance' => null,
            'quantite_suggeree' => null,
            'fournisseur_suggere_id' => null,
            'cout_estime' => null,
            'confiance' => 'elevee',
            'calcule_le' => now(),
        ]);
    }

    private function creerAlerteActionRequise(
        Company $company,
        \DateTimeInterface $echeance,
        array $derniereDonnees,
        AlertLevel $niveau = AlertLevel::ActionRequise,
        AlertStatus $statut = AlertStatus::Ouverte,
        ?\DateTimeInterface $reporteeJusquAu = null,
    ): Alert {
        return Alert::factory()->create([
            'company_id' => $company->id,
            'type' => 'stock_risque_rupture',
            'agent_emetteur' => 'agent_stock',
            'niveau' => $niveau,
            'statut' => $statut,
            'echeance' => $echeance,
            'reportee_jusqu_au' => $reporteeJusquAu,
            'derniere_donnees' => $derniereDonnees,
        ]);
    }

    private function seedPortefeuille(Company $company, int $nombreDeProduits): void
    {
        for ($i = 0; $i < $nombreDeProduits; $i++) {
            $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true]);
            StockItem::factory()->create(['company_id' => $company->id, 'product_id' => $product->id, 'quantite_disponible' => 100]);

            for ($j = 1; $j <= 15; $j++) {
                Sale::factory()->create([
                    'company_id' => $company->id,
                    'product_id' => $product->id,
                    'date_vente' => now()->subDays($j)->toDateString(),
                    'quantite' => 3,
                    'montant' => 60,
                ]);
            }
        }
    }

    private function kpiParCle($resume, string $cle)
    {
        foreach ($resume->kpis as $kpi) {
            if ($kpi->cle === $cle) {
                return $kpi;
            }
        }

        $this->fail("KPI '{$cle}' introuvable dans le résumé.");
    }
}
