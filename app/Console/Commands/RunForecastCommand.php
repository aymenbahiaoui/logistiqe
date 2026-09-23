<?php

namespace App\Console\Commands;

use App\Enums\ForecastSnapshotOrigin;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\Forecast;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\ForecastAlertGenerator;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Forecasting\DemandForecaster;
use App\Services\Forecasting\EcartAnalyzer;
use App\Services\Forecasting\Results\FiabiliteResult;
use App\Services\Forecasting\Results\ForecastResult;
use App\Services\Forecasting\Results\StockoutRiskResult;
use App\Services\Forecasting\Results\UnderperformanceResult;
use App\Services\Forecasting\StockoutRiskComposer;
use App\Services\Forecasting\Support\SalesHistoryFetcher;
use App\Services\Forecasting\UnderperformanceDetector;
use App\Services\Achats\SupplierLeadTimeEstimator;
use App\Services\Logistics\Confidence;
use App\Services\Logistics\ReorderPointCalculator;
use App\Services\Logistics\Results\SupplierReliabilityResult;
use App\Services\Logistics\SalesVelocityCalculator;
use App\Services\Logistics\StockCoverageCalculator;
use App\Services\Logistics\Support\DailySalesSeries;
use App\Services\Logistics\SupplierReliabilityScorer;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Console\Command;

/**
 * "Agent Prévision" — the daily entry point for the whole demand-forecasting
 * feature. Every CALCULATION lives in the pure PHP services under
 * App\Services\Forecasting and App\Services\Logistics (reused via
 * composition, never re-implemented); this command's job is strictly to pull
 * data in (via App\Services\Forecasting\Support\SalesHistoryFetcher, the one
 * Eloquent-touching helper in that namespace, shared with
 * BacktestForecastCommand so both bound their sales window identically),
 * call those services, and write the results back out.
 *
 * Per company, per active product: pulls up to ~800 days of daily sales
 * history (enough to cover the >=365-day seasonality threshold plus a full
 * year-over-year comparison window), runs DemandForecaster for the 30/60/90
 * day horizons, upserts `forecasts`, writes an immutable App\Models\
 * ForecastSnapshot per (product, horizon) for EvaluateForecastGapsCommand to
 * evaluate later, evaluates stockout risk, evaluates underperformance on a
 * weekly-aggregated series, and dispatches/clears alerts accordingly.
 *
 * Gamme- and marque-level forecasts/underperformance are computed from the
 * AGGREGATED sales history of every product sharing that gamme/marque
 * (summing each product's already-fetched daily facts before ever calling
 * DemandForecaster/UnderperformanceDetector), not by summing independent
 * per-product forecasts: a shared trend or seasonal pattern across a whole
 * gamme is a real signal that gets diluted/lost if each product is
 * forecast in isolation and the results merely added up afterwards. No
 * ForecastSnapshot is written for these (the table's product_id is a
 * required FK — there is no single product to point at).
 */
class RunForecastCommand extends Command
{
    protected $signature = 'forecast:run {--company= : Ne traiter que cette entreprise (ID)}';

    protected $description = 'Calcule les prévisions de demande, détecte les sous-performances et génère les alertes de risque de rupture.';

    private const HORIZONS = [30, 60, 90];

    /** Fallback supplier lead time (days) when a product has no supplier on record. */
    private const DELAI_FOURNISSEUR_DEFAUT_JOURS = 7;

    /** Days of history pulled per product: >=365 (seasonality) + a horizon-sized N-1 window + margin. */
    private const HISTORIQUE_JOURS = 800;

    public function __construct(
        private readonly DemandForecaster $forecaster,
        private readonly SalesVelocityCalculator $velocityCalculator,
        private readonly StockCoverageCalculator $coverageCalculator,
        private readonly ReorderPointCalculator $reorderPointCalculator,
        private readonly SupplierReliabilityScorer $reliabilityScorer,
        private readonly SupplierLeadTimeEstimator $leadTimeEstimator,
        private readonly StockoutRiskComposer $stockoutComposer,
        private readonly UnderperformanceDetector $underperformanceDetector,
        private readonly EcartAnalyzer $ecartAnalyzer,
        private readonly SalesHistoryFetcher $historyFetcher,
        private readonly AlertEngine $alertEngine,
        private readonly ExecutiveSummaryCacheVersion $cacheVersion,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $dateReference = CarbonImmutable::now()->startOfDay();

        $companyOption = $this->option('company');
        $companies = $companyOption !== null
            ? Company::where('id', (int) $companyOption)->get()
            : Company::whereNull('suspended_at')->get();

        if ($companies->isEmpty()) {
            $this->warn('Aucune entreprise correspondante.');

            return self::SUCCESS;
        }

        $totaux = ['produits' => 0, 'previsions' => 0, 'alertes' => 0, 'declins' => 0];

        foreach ($companies as $company) {
            $resultat = $this->traiterEntreprise($company, $dateReference);

            foreach ($resultat as $cle => $valeur) {
                $totaux[$cle] += $valeur;
            }
        }

        $this->info(sprintf(
            'Prévisions terminées : %d entreprise(s), %d produit(s) traité(s), %d prévision(s) enregistrée(s), '.
                '%d alerte(s) émise(s)/mise(s) à jour, %d déclin(s) détecté(s).',
            $companies->count(),
            $totaux['produits'],
            $totaux['previsions'],
            $totaux['alertes'],
            $totaux['declins'],
        ));

        return self::SUCCESS;
    }

    /**
     * @return array{produits: int, previsions: int, alertes: int, declins: int}
     */
    private function traiterEntreprise(Company $company, CarbonImmutable $dateReference): array
    {
        $produits = Product::where('company_id', $company->id)->where('actif', true)->get();

        $previsions = 0;
        $alertes = 0;
        $declins = 0;

        /** @var array<int, array<array{date: DateTimeImmutable, quantite: float}>> $historiquesParProduit */
        $historiquesParProduit = [];

        /** @var list<array{product: Product, stockDisponible: float, risque: StockoutRiskResult}> $risquesRupture */
        $risquesRupture = [];

        /** @var list<array{product: ?Product, titre: string, resultat: UnderperformanceResult}> $sousPerformances */
        $sousPerformances = [];

        foreach ($produits as $produit) {
            $historique = $this->historiqueVentes($company, $produit->id, $dateReference);
            $historiquesParProduit[$produit->id] = $historique;

            $previsions += $this->calculerEtEnregistrerPrevisions($company, 'produit', (string) $produit->id, $produit->id, $historique, $dateReference);

            $stockDisponible = (float) $produit->totalStockDisponible();
            $risque = $this->evaluerRisqueRupture($company, $produit, $historique, $dateReference);
            $risquesRupture[] = ['product' => $produit, 'stockDisponible' => $stockDisponible, 'risque' => $risque];
            if ($risque->risqueDetecte) {
                $alertes++;
            }

            $titreProduit = sprintf('Sous-performance — %s', $produit->designation);
            $resultatDeclin = $this->evaluerDeclin($company, $produit->designation, $historique, $dateReference);
            $sousPerformances[] = ['product' => $produit, 'titre' => $titreProduit, 'resultat' => $resultatDeclin];
            if ($resultatDeclin->enDeclin) {
                $declins++;
            }
        }

        foreach (['gamme', 'marque'] as $champ) {
            $valeurs = $produits->pluck($champ)->filter()->unique()->values();

            foreach ($valeurs as $valeur) {
                $idsProduits = $produits->where($champ, $valeur)->pluck('id');
                $historiqueAgrege = $this->fusionnerHistoriques($historiquesParProduit, $idsProduits);

                $previsions += $this->calculerEtEnregistrerPrevisions($company, $champ, (string) $valeur, null, $historiqueAgrege, $dateReference);

                $libelle = $champ === 'gamme' ? "la gamme {$valeur}" : "la marque {$valeur}";
                $titre = sprintf('Sous-performance — %s %s', $champ, $valeur);
                $resultatDeclin = $this->evaluerDeclin($company, $libelle, $historiqueAgrege, $dateReference);
                $sousPerformances[] = ['product' => null, 'titre' => $titre, 'resultat' => $resultatDeclin];
                if ($resultatDeclin->enDeclin) {
                    $declins++;
                }
            }
        }

        $generateur = new ForecastAlertGenerator($risquesRupture, $sousPerformances);
        $this->alertEngine->executer($company, $generateur);

        // Agent Exécutif: this run just refreshed `forecasts` and Agent
        // Prévision's `alerts` rows (risque_rupture, sous_performance) for
        // this company — both feed ExecutiveSummaryService::resumer()'s
        // cached bundle (the narrative's underperformance sentence in
        // particular). This is the ONLY place AlertEngine::executer() runs
        // for Agent Prévision, so a separate hook on AlertEngine itself
        // would be redundant with this one.
        $this->cacheVersion->invalider($company->id);

        return ['produits' => $produits->count(), 'previsions' => $previsions, 'alertes' => $alertes, 'declins' => $declins];
    }

    /**
     * @param  array<array{date: DateTimeImmutable, quantite: float}>  $historique
     */
    private function calculerEtEnregistrerPrevisions(
        Company $company,
        string $cibleType,
        string $cibleCode,
        ?int $productId,
        array $historique,
        CarbonImmutable $dateReference,
    ): int {
        // Gamme/marque targets have no single product to score reliability
        // against (forecast_snapshots.product_id is a required FK — see its
        // migration), so this stays null for them and plafonnerConfiance()
        // leaves DemandForecaster's own confidence untouched.
        $fiabiliteProduit = $productId !== null
            ? $this->fiabiliteProduit($company, $productId, $dateReference)
            : null;

        foreach (self::HORIZONS as $horizon) {
            $resultat = $this->forecaster->prevoir($historique, $horizon, $dateReference);
            $confiance = $this->plafonnerConfiance($resultat->confiance, $fiabiliteProduit);

            $this->upsertForecast($company, $cibleType, $cibleCode, $productId, $horizon, $resultat, $confiance, $dateReference);

            if ($productId !== null) {
                $this->ecrireInstantane($company, $productId, $horizon, $resultat, $confiance, $dateReference);
            }
        }

        return count(self::HORIZONS);
    }

    /**
     * MAPE-derived reliability verdict for this product, from its own
     * evaluated ForecastSnapshot history over the last 6 calendar months —
     * see EcartAnalyzer::fiabilite(). Queried once per target rather than
     * once per horizon, since it doesn't vary by horizon.
     */
    private function fiabiliteProduit(Company $company, int $productId, CarbonImmutable $dateReference): FiabiliteResult
    {
        $ecarts = ForecastSnapshot::where('company_id', $company->id)
            ->where('product_id', $productId)
            ->whereNotNull('ecart_pourcentage')
            ->where('evalue_le', '>=', $dateReference->copy()->subMonths(6))
            ->pluck('ecart_pourcentage')
            ->map(static fn ($v): float => (float) $v)
            ->all();

        return $this->ecartAnalyzer->fiabilite($ecarts);
    }

    /**
     * Only ever pulls confidence DOWN, never up — DemandForecaster's own
     * confidence already accounts for everything it alone can see (history
     * length, seasonality); this can only add a documented reason to trust a
     * specific product's forecasts LESS, based on how the engine has
     * actually performed for it in the past (Prompt 19 §4's closing
     * requirement). Left untouched when there isn't yet a single evaluated
     * snapshot for this product: "we don't know yet" is not the same signal
     * as "this was measured and found unreliable" — treating them the same
     * would cap nearly every forecast to Faible for months after this
     * feature first ships (or after forecast:backtest has been run).
     */
    private function plafonnerConfiance(Confidence $confiance, ?FiabiliteResult $fiabilite): Confidence
    {
        if ($fiabilite === null || $fiabilite->nombreEvaluations === 0) {
            return $confiance;
        }

        return Confidence::laPlusFaible($confiance, $fiabilite->confiance);
    }

    private function upsertForecast(
        Company $company,
        string $cibleType,
        string $cibleCode,
        ?int $productId,
        int $horizon,
        ForecastResult $resultat,
        Confidence $confiance,
        CarbonImmutable $dateReference,
    ): void {
        Forecast::updateOrCreate(
            [
                'company_id' => $company->id,
                'cible_type' => $cibleType,
                'cible_code' => $cibleCode,
                'horizon_jours' => $horizon,
            ],
            [
                'product_id' => $productId,
                'valeur' => $resultat->valeur,
                'methode' => $resultat->methode,
                'confiance' => $confiance->value,
                'calcule_le' => $dateReference,
            ],
        );
    }

    /**
     * Writes this run's ForecastSnapshot for one (product, horizon) pair —
     * an immutable record of what was JUST predicted, evaluated later by
     * forecast:evaluer-ecarts once its periode_fin has passed.
     * firstOrNewParCleNaturelle() only ever matches TODAY's own
     * not-yet-evaluated row on a same-day rerun; it can never collide with
     * an already-evaluated row, since periode_fin (today + horizon) cannot
     * be in the past yet.
     */
    private function ecrireInstantane(
        Company $company,
        int $productId,
        int $horizon,
        ForecastResult $resultat,
        Confidence $confiance,
        CarbonImmutable $dateReference,
    ): void {
        $snapshot = ForecastSnapshot::firstOrNewParCleNaturelle($company->id, $productId, $dateReference->toDateString(), $horizon);

        $snapshot->fill([
            'genere_le' => $dateReference,
            'periode_fin' => $dateReference->copy()->addDays($horizon)->toDateString(),
            'quantite_prevue' => $resultat->valeur,
            'methode' => $resultat->methode,
            'confiance' => $confiance->value,
            'origine' => ForecastSnapshotOrigin::Reel->value,
        ])->save();
    }

    /**
     * @param  array<array{date: DateTimeImmutable, quantite: float}>  $historique
     */
    private function evaluerRisqueRupture(Company $company, Product $produit, array $historique, CarbonImmutable $dateReference): StockoutRiskResult
    {
        $vitesse = $this->velocityCalculator->calculer($historique, $dateReference);
        $stockDisponible = (float) $produit->totalStockDisponible();
        $couverture = $this->coverageCalculator->calculer($stockDisponible, $vitesse);

        [$fiabilite, $delaiFournisseur] = $this->fiabiliteEtDelaiFournisseur($company, $produit);

        $pointDeCommande = $this->reorderPointCalculator->calculer($vitesse, $historique, $delaiFournisseur, $fiabilite, $dateReference);
        $prevision90 = $this->forecaster->prevoir($historique, 90, $dateReference);

        return $this->stockoutComposer->composer($stockDisponible, $couverture, $pointDeCommande, $prevision90, $dateReference);
    }

    /**
     * Builds the supplier's reliability result AND the "boucle fermée"
     * lead time to feed ReorderPointCalculator, from the SAME purchase-order
     * history fetch (one query, two derived views) — see
     * App\Services\Achats\SupplierLeadTimeEstimator's docblock for why this
     * is deliberately a different figure from `ecartMoyenJours`.
     *
     * `incident` now reflects the real, recorded App\Models\PurchaseOrderLine
     * data (closing the gap this method used to hardcode as `false` before
     * that column existed): an order counts as having an incident when ANY
     * of its lines does.
     *
     * @return array{0: SupplierReliabilityResult, 1: int}
     */
    private function fiabiliteEtDelaiFournisseur(Company $company, Product $produit): array
    {
        if ($produit->supplier_id === null) {
            return [$this->reliabilityScorer->calculer([]), self::DELAI_FOURNISSEUR_DEFAUT_JOURS];
        }

        $commandes = PurchaseOrder::where('company_id', $company->id)
            ->where('supplier_id', $produit->supplier_id)
            ->with('lines')
            ->get();

        $commandesFiabilite = $commandes->whereNotNull('date_promise')
            ->map(fn (PurchaseOrder $commande): array => [
                'datePromise' => new DateTimeImmutable($commande->date_promise->format('Y-m-d')),
                'dateReceptionReelle' => $commande->date_reception_reelle !== null
                    ? new DateTimeImmutable($commande->date_reception_reelle->format('Y-m-d'))
                    : null,
                'incident' => $commande->lines->contains(fn ($ligne): bool => (bool) $ligne->incident),
            ])
            ->values()
            ->all();

        $fiabilite = $this->reliabilityScorer->calculer($commandesFiabilite);

        $commandesDelai = $commandes
            ->map(fn (PurchaseOrder $commande): array => [
                'dateCommande' => new DateTimeImmutable($commande->date_commande->format('Y-m-d')),
                'dateReceptionReelle' => $commande->date_reception_reelle !== null
                    ? new DateTimeImmutable($commande->date_reception_reelle->format('Y-m-d'))
                    : null,
            ])
            ->values()
            ->all();

        $delaiReelConstate = $this->leadTimeEstimator->estimer($commandesDelai);

        $delaiFournisseur = $delaiReelConstate !== null
            ? (int) round($delaiReelConstate)
            : ($produit->supplier?->delai_annonce_jours ?? self::DELAI_FOURNISSEUR_DEFAUT_JOURS);

        return [$fiabilite, $delaiFournisseur];
    }

    /**
     * @param  array<array{date: DateTimeImmutable, quantite: float}>  $historique
     */
    private function evaluerDeclin(
        Company $company,
        string $libelle,
        array $historique,
        CarbonImmutable $dateReference,
    ): UnderperformanceResult {
        // Thresholds live in company_settings (see CompanySettings) — see
        // 2026_09_21_100001_add_seuils_commerciaux_to_company_settings_table.php
        // for why these moved out of companies.parametres.
        $settings = CompanySettings::forCompany($company->id);
        $seuilBaisse = $settings->seuil_baisse_significative_pourcentage ?? CompanySettings::DEFAUT_SEUIL_BAISSE_SIGNIFICATIVE_POURCENTAGE;
        $seuilDuree = $settings->seuil_baisse_duree_semaines ?? CompanySettings::DEFAUT_SEUIL_BAISSE_DUREE_SEMAINES;

        $semaines = max(8, 4 * $seuilDuree);
        $hebdo = $this->agregerHebdomadaire($historique, $dateReference, $semaines);

        return $this->underperformanceDetector->detecter($libelle, $hebdo, $seuilBaisse, $seuilDuree);
    }

    /**
     * @param  array<array{date: DateTimeImmutable, quantite: float}>  $historique
     * @return array<int, float> Weekly totals, oldest first.
     */
    private function agregerHebdomadaire(array $historique, CarbonImmutable $dateReference, int $semaines): array
    {
        $serie = new DailySalesSeries($historique, $dateReference);
        $jours = $serie->serieCalendaire($semaines * 7);

        return array_map(
            static fn (array $semaine): float => array_sum($semaine),
            array_chunk($jours, 7),
        );
    }

    /**
     * @param  array<int, array<array{date: DateTimeImmutable, quantite: float}>>  $historiquesParProduit
     * @param  \Illuminate\Support\Collection<int, int>  $idsProduits
     * @return array<array{date: DateTimeImmutable, quantite: float}>
     */
    private function fusionnerHistoriques(array $historiquesParProduit, $idsProduits): array
    {
        $fusion = [];

        foreach ($idsProduits as $id) {
            $fusion = array_merge($fusion, $historiquesParProduit[$id] ?? []);
        }

        return $fusion;
    }

    /**
     * @return array<array{date: DateTimeImmutable, quantite: float}>
     */
    private function historiqueVentes(Company $company, int $productId, CarbonImmutable $dateReference): array
    {
        return $this->historyFetcher->pour($company, $productId, $dateReference, self::HISTORIQUE_JOURS);
    }
}
