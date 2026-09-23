<?php

namespace App\Console\Commands;

use App\Enums\DlcEscalationLevel;
use App\Enums\SituationSousPerformance;
use App\Enums\StockClassificationStatus;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\Customer;
use App\Models\DlcRiskAssessment;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesTarget;
use App\Models\StockClassification;
use App\Models\StockItem;
use App\Enums\NiveauAutorisation;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\SalesUnderperformanceAlertGenerator;
use App\Services\Commercial\AbsorptionAnalyzer;
use App\Services\Commercial\AutorisationPolicy;
use App\Services\Commercial\CommercialActionRecommender;
use App\Services\Commercial\CommercialContextInput;
use App\Services\Commercial\CustomerChurnDetector;
use App\Services\Commercial\ObjectifPeriodeInput;
use App\Services\Commercial\Results\AbsorptionResult;
use App\Services\Commercial\Results\CustomerChurnResult;
use App\Services\Commercial\Results\RecommandationCommercialeResult;
use App\Services\Commercial\SousPerformanceAnalyzer;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Forecasting\Support\SalesHistoryFetcher;
use App\Services\Logistics\SalesVelocityCalculator;
use App\Services\Logistics\StockCoverageCalculator;
use App\Services\Logistics\Support\DailySalesSeries;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Console\Command;

/**
 * Nightly, full-company sweep for business plan §5's three-reference
 * sous-performance detection + commercial-action recommendation. Runs at
 * 03:25 — after `forecast:evaluer-ecarts` (03:05, fresh écart-vs-prévision
 * data), `dlc:recalculer` (03:15, fresh DlcRiskAssessment) and
 * `fournisseurs:recalculer-alertes` (03:20) — see bootstrap/app.php.
 *
 * ## Scope coverage
 *
 * Runs the FULL analysis (all three reference signals + the complete
 * CommercialActionRecommender rule chain: DLC, rotation, gamme siblings,
 * zone/canal concentration, customer churn, stock/marge) for every ACTIVE
 * PRODUCT — every signal genuinely lives at that grain. It also runs the
 * three-reference DETECTION (objectif + historique only — see below) for
 * every GAMME and every MARQUE present on active products, aggregating
 * member products' sales, with a SIMPLIFIED recommendation context
 * (aggregated churn only; DLC/rotation/zone-canal/marge signals don't
 * aggregate cleanly across a whole gamme/marque and are left null rather
 * than approximated unreliably) — same treatment for both, since neither
 * grain has a single product instance to hang the fuller signals on.
 * Finally, ONE global (whole-company) scope is evaluated the same simplified
 * way every run — exactly like gamme/marque, whether or not a `global`-scope
 * App\Models\SalesTarget exists for the current month (see `objectifGlobal()`
 * / the other `objectif*()` helpers, all tolerant of a missing target).
 *
 * The "décrochage prévision" signal is structurally unavailable above
 * produit grain: `forecast_snapshots.product_id` is a required FK (Prompt
 * 19) — no snapshot exists for a gamme/marque/the company as a whole. Those
 * rows therefore only ever evaluate the other two signals;
 * SousPerformanceAnalyzer already handles a permanently-null third signal
 * without failing (same "sans objectif -> retombe sur l'historique" spirit
 * as a missing objectif).
 *
 * ## Absorption (Phase 2 §5)
 *
 * Every produit/gamme/marque situation with a genuine historique decline
 * (`situation->historique->enDeclin`) is additionally checked against
 * App\Services\Commercial\AbsorptionAnalyzer: does its lost volume show up
 * as growth among SIBLING scopes (other products in the same gamme; other
 * gammes; other marques)? This never changes the detection or the
 * recommended action — it's an honesty annotation carried in the alert's
 * `donnees` (`absorptionPourcentage`) so a manager can tell a genuine loss
 * from a likely internal shift. Not computed for the global scope (nothing
 * "outside" the whole company to absorb into).
 *
 * ## Niveaux d'autorisation (Phase 2 §5)
 *
 * Whenever the recommended action proposes a concrete remise
 * (`recommandation->remiseProposeePourcentage`), App\Services\Commercial\
 * AutorisationPolicy decides the minimum App\Enums\Role required to
 * validate it (App\Models\CompanySettings's manager/owner thresholds),
 * carried in the alert as `niveauAutorisationRequis` — validated via
 * App\Http\Controllers\AlertController::valider().
 */
class AnalyzeSalesUnderperformanceCommand extends Command
{
    protected $signature = 'ventes:analyser-sous-performance {--company= : Ne traiter que cette entreprise (ID)}';

    protected $description = "Détecte les sous-performances commerciales (objectif/historique/prévision) et recommande une action.";

    /** Weeks of history fed to UnderperformanceDetector — mirrors RunForecastCommand's own floor. */
    private const SEMAINES_HISTORIQUE_MINIMUM = 8;

    /** A ForecastSnapshot evaluated more than this many days ago is too stale to use as the "décrochage prévision" signal. */
    private const JOURS_FRAICHEUR_PREVISION_MAX = 45;

    public function __construct(
        private readonly SalesHistoryFetcher $historyFetcher,
        private readonly SousPerformanceAnalyzer $sousPerformanceAnalyzer,
        private readonly CustomerChurnDetector $churnDetector,
        private readonly CommercialActionRecommender $recommender,
        private readonly SalesVelocityCalculator $velocityCalculator,
        private readonly StockCoverageCalculator $coverageCalculator,
        private readonly AlertEngine $alertEngine,
        private readonly ExecutiveSummaryCacheVersion $cacheVersion,
        private readonly AbsorptionAnalyzer $absorptionAnalyzer,
        private readonly AutorisationPolicy $autorisationPolicy,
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

        $totalSituations = 0;

        foreach ($companies as $company) {
            $totalSituations += $this->traiterEntreprise($company, $dateReference);
        }

        $this->info(sprintf(
            '%d entreprise(s) traitée(s), %d situation(s) de sous-performance détectée(s).',
            $companies->count(),
            $totalSituations,
        ));

        return self::SUCCESS;
    }

    private function traiterEntreprise(Company $company, CarbonImmutable $dateReference): int
    {
        $settings = CompanySettings::forCompany($company->id);
        $produits = Product::where('company_id', $company->id)->where('actif', true)->get();

        if ($produits->isEmpty()) {
            return 0;
        }

        [$debutMois, $joursEcoules, $joursTotalMois] = $this->limitesMois($dateReference);

        /** @var array<int, array<array{date: DateTimeImmutable, quantite: float}>> $historiqueParProduit */
        $historiqueParProduit = [];
        /** @var array<int, bool> $declinParProduit */
        $declinParProduit = [];
        // Phase 2 §5 — recent-half-minus-prior-half quantity delta per
        // product, over the same 16-week window already fetched for
        // UnderperformanceDetector. Feeds App\Services\Commercial\
        // AbsorptionAnalyzer at every grain (produit/gamme/marque): summing
        // these per-product deltas across a group equals the delta of the
        // group's own aggregated series (linearity of a difference of
        // sums), so gamme/marque-level variation never needs its own
        // separate weekly-series aggregation.
        /** @var array<int, float> $variationParProduit */
        $variationParProduit = [];

        // Pass 1 — cheap historique-only decline flag per product, needed
        // before pass 2 so each product can know how many gamme siblings
        // are ALSO declining (CommercialActionRecommender rule 3).
        foreach ($produits as $produit) {
            $historique = $this->historyFetcher->pour($company, $produit->id, $dateReference);
            $historiqueParProduit[$produit->id] = $historique;

            $hebdo = $this->agregerHebdomadaire($historique, $dateReference);
            $resultat = $this->sousPerformanceAnalyzer->analyser(
                $produit->designation,
                $hebdo,
                (float) $settings->seuil_baisse_significative_pourcentage,
                (int) $settings->seuil_baisse_duree_semaines,
                0.0,
                0.0,
                null,
                (float) $settings->seuil_retard_objectif_pourcentage,
                null,
                (float) $settings->seuil_ecart_prevision_pourcentage,
            );
            $declinParProduit[$produit->id] = $resultat->historique->enDeclin;
            $variationParProduit[$produit->id] = $this->varianceRecentePeriode($hebdo);
        }

        $situations = [];
        // Running remaining envelope for THIS run — see budgetPromotionnelRestant()'s
        // docblock for why this is per-run, not a persisted monthly ledger.
        $budgetRestant = (float) $settings->budget_promotionnel_mensuel_dh;

        // Pass 2 — full per-product analysis.
        foreach ($produits as $produit) {
            $item = $this->analyserProduit(
                $company,
                $produit,
                $produits,
                $historiqueParProduit[$produit->id],
                $declinParProduit,
                $variationParProduit,
                $settings,
                $dateReference,
                $debutMois,
                $joursEcoules,
                $joursTotalMois,
                $budgetRestant,
            );

            if ($item !== null) {
                $situations[] = $item;
                $budgetRestant = $this->decrementerBudget($budgetRestant, $item['recommandation']);
            }
        }

        // Gamme-level, simplified (see class docblock).
        $gammes = $produits->pluck('gamme')->filter()->unique()->values();
        /** @var array<string, float> $variationParGamme */
        $variationParGamme = [];
        foreach ($gammes as $gamme) {
            $variationParGamme[$gamme] = $produits->where('gamme', $gamme)
                ->sum(fn (Product $p): float => $variationParProduit[$p->id] ?? 0.0);
        }

        foreach ($gammes as $gamme) {
            $variationSiblingsPositive = 0.0;
            foreach ($variationParGamme as $autreGamme => $variation) {
                if ($autreGamme !== $gamme && $variation > 0.0) {
                    $variationSiblingsPositive += $variation;
                }
            }
            $absorption = $this->absorptionAnalyzer->analyser($variationParGamme[$gamme], $variationSiblingsPositive, (float) $settings->seuil_absorption_pourcentage);

            $item = $this->analyserScopeAgrege(
                $company,
                'gamme',
                $gamme,
                "la gamme {$gamme}",
                $produits->where('gamme', $gamme),
                $historiqueParProduit,
                $settings,
                $dateReference,
                $debutMois,
                $joursEcoules,
                $joursTotalMois,
                $budgetRestant,
                $absorption,
            );

            if ($item !== null) {
                $situations[] = $item;
                $budgetRestant = $this->decrementerBudget($budgetRestant, $item['recommandation']);
            }
        }

        // Marque-level, simplified — same treatment as gamme above (Phase 2 §5).
        $marques = $produits->pluck('marque')->filter()->unique()->values();
        /** @var array<string, float> $variationParMarque */
        $variationParMarque = [];
        foreach ($marques as $marque) {
            $variationParMarque[$marque] = $produits->where('marque', $marque)
                ->sum(fn (Product $p): float => $variationParProduit[$p->id] ?? 0.0);
        }

        foreach ($marques as $marque) {
            $variationSiblingsPositive = 0.0;
            foreach ($variationParMarque as $autreMarque => $variation) {
                if ($autreMarque !== $marque && $variation > 0.0) {
                    $variationSiblingsPositive += $variation;
                }
            }
            $absorption = $this->absorptionAnalyzer->analyser($variationParMarque[$marque], $variationSiblingsPositive, (float) $settings->seuil_absorption_pourcentage);

            $item = $this->analyserScopeAgrege(
                $company,
                'marque',
                $marque,
                "la marque {$marque}",
                $produits->where('marque', $marque),
                $historiqueParProduit,
                $settings,
                $dateReference,
                $debutMois,
                $joursEcoules,
                $joursTotalMois,
                $budgetRestant,
                $absorption,
            );

            if ($item !== null) {
                $situations[] = $item;
                $budgetRestant = $this->decrementerBudget($budgetRestant, $item['recommandation']);
            }
        }

        // Global (whole-company) scope, simplified — never absorption (Phase
        // 2 §5 docblock): there is nothing "outside" the whole company for
        // its own decline to be absorbed into.
        $itemGlobal = $this->analyserScopeAgrege(
            $company,
            'global',
            'global',
            'l\'ensemble de la société',
            $produits,
            $historiqueParProduit,
            $settings,
            $dateReference,
            $debutMois,
            $joursEcoules,
            $joursTotalMois,
            $budgetRestant,
            null,
        );

        if ($itemGlobal !== null) {
            $situations[] = $itemGlobal;
            $budgetRestant = $this->decrementerBudget($budgetRestant, $itemGlobal['recommandation']);
        }

        $generateur = new SalesUnderperformanceAlertGenerator($situations);
        $this->alertEngine->executer($company, $generateur);
        $this->cacheVersion->invalider($company->id);

        return count($situations);
    }

    /**
     * @return array{0: CarbonImmutable, 1: int, 2: int} [début du mois, jours écoulés (>=1), jours totaux du mois]
     */
    private function limitesMois(CarbonImmutable $dateReference): array
    {
        $debutMois = $dateReference->copy()->startOfMonth();
        $joursEcoules = max(1, $debutMois->diffInDays($dateReference) + 1);
        $joursTotalMois = $debutMois->daysInMonth;

        return [$debutMois, $joursEcoules, $joursTotalMois];
    }

    /**
     * @param  array<array{date: DateTimeImmutable, quantite: float}>  $historique
     * @return array<int, float>
     */
    private function agregerHebdomadaire(array $historique, CarbonImmutable $dateReference): array
    {
        $serie = new DailySalesSeries($historique, $dateReference);
        $jours = $serie->serieCalendaire(self::SEMAINES_HISTORIQUE_MINIMUM * 2 * 7);

        return array_map(static fn (array $semaine): float => array_sum($semaine), array_chunk($jours, 7));
    }

    /**
     * Recent half of the weekly series minus its prior half — the quantity
     * delta App\Services\Commercial\AbsorptionAnalyzer compares across
     * sibling scopes (Phase 2 §5). Negative means a decline.
     *
     * @param  array<int, float>  $hebdo
     */
    private function varianceRecentePeriode(array $hebdo): float
    {
        $milieu = intdiv(count($hebdo), 2);

        return array_sum(array_slice($hebdo, $milieu)) - array_sum(array_slice($hebdo, 0, $milieu));
    }

    /**
     * Phase 2 §5 — App\Services\Commercial\AutorisationPolicy applied to
     * this run's proposed remise, or null when the recommended action
     * doesn't propose one (Liquidation/AnimationCommerciale/RelanceClients).
     */
    private function niveauAutorisationRequis(RecommandationCommercialeResult $recommandation, CompanySettings $settings): ?NiveauAutorisation
    {
        if ($recommandation->remiseProposeePourcentage === null) {
            return null;
        }

        return $this->autorisationPolicy->niveauRequis(
            $recommandation->remiseProposeePourcentage,
            (float) $settings->seuil_remise_autorisation_manager_pourcentage,
            (float) $settings->seuil_remise_autorisation_owner_pourcentage,
        );
    }

    /**
     * @param  array<array{date: DateTimeImmutable, quantite: float}>  $historique
     * @param  array<int, bool>  $declinParProduit
     * @param  array<int, float>  $variationParProduit
     * @return ?array{libelle: string, product: Product, situation: \App\Services\Commercial\Results\SousPerformanceResult, recommandation: \App\Services\Commercial\Results\RecommandationCommercialeResult, absorption: AbsorptionResult, niveauAutorisationRequis: ?NiveauAutorisation}
     */
    private function analyserProduit(
        Company $company,
        Product $produit,
        $tousLesProduits,
        array $historique,
        array $declinParProduit,
        array $variationParProduit,
        CompanySettings $settings,
        CarbonImmutable $dateReference,
        CarbonImmutable $debutMois,
        int $joursEcoules,
        int $joursTotalMois,
        float $budgetRestant,
    ): ?array {
        [$quantiteRealisee, $montantRealisee] = $this->realiseDepuis($company, $produit->id, $debutMois, $dateReference);

        $objectif = $this->objectifProduit($company, $produit, $debutMois, $joursEcoules, $joursTotalMois);
        $ecartPrevision = $this->ecartPrevisionRecent($company, $produit->id, $dateReference);

        $hebdo = $this->agregerHebdomadaire($historique, $dateReference);

        $resultat = $this->sousPerformanceAnalyzer->analyser(
            $produit->designation,
            $hebdo,
            (float) $settings->seuil_baisse_significative_pourcentage,
            (int) $settings->seuil_baisse_duree_semaines,
            $quantiteRealisee,
            $montantRealisee,
            $objectif,
            (float) $settings->seuil_retard_objectif_pourcentage,
            $ecartPrevision,
            (float) $settings->seuil_ecart_prevision_pourcentage,
        );

        if ($resultat->situation === SituationSousPerformance::Aucune) {
            return null;
        }

        $referencesGammeEnBaisse = $produit->gamme !== null
            ? $tousLesProduits->where('gamme', $produit->gamme)
                ->reject(fn (Product $p): bool => $p->id === $produit->id)
                ->filter(fn (Product $p): bool => $declinParProduit[$p->id] ?? false)
                ->count()
            : 0;

        $contexte = new CommercialContextInput(
            niveauDlcLePlusUrgent: $this->niveauDlcLePlusUrgent($company, $produit->id),
            rotationQuasiNulle: $this->rotationQuasiNulle($company, $produit->id),
            couvertureJours: $this->couvertureJours($company, $produit, $historique, $dateReference),
            margeActuellePourcentage: $this->margePourcentage($produit),
            referencesGammeEnBaisseCount: $referencesGammeEnBaisse,
            zoneConcentreeEnBaisse: $this->localisationConcentree($company, $produit->id, $dateReference, 'zone'),
            canalConcentreEnBaisse: $this->localisationConcentree($company, $produit->id, $dateReference, 'canal'),
            churn: $this->churnProduit($company, $produit->id, $dateReference),
            montantRealiseePeriodeDh: $montantRealisee,
            valeurStockDisponibleDh: $this->valeurStockDisponible($company, [$produit->id]),
        );

        $recommandation = $this->recommender->recommander(
            $contexte,
            (float) $settings->marge_minimale_pourcentage,
            (float) $settings->remise_maximale_pourcentage,
            $budgetRestant,
            $dateReference,
        );

        $absorption = $this->absorptionProduit($produit, $tousLesProduits, $variationParProduit, (float) $settings->seuil_absorption_pourcentage);

        return [
            'libelle' => $produit->designation,
            'product' => $produit,
            'situation' => $resultat,
            'recommandation' => $recommandation,
            'absorption' => $absorption,
            'niveauAutorisationRequis' => $this->niveauAutorisationRequis($recommandation, $settings),
        ];
    }

    /**
     * Sibling group = other active products in the SAME gamme (null gamme
     * -> no grouping possible, never absorbed — see class docblock).
     *
     * @param  array<int, float>  $variationParProduit
     */
    private function absorptionProduit(Product $produit, $tousLesProduits, array $variationParProduit, float $seuil): AbsorptionResult
    {
        if ($produit->gamme === null) {
            return new AbsorptionResult(absorbee: false, pourcentage: null);
        }

        $variationEntite = $variationParProduit[$produit->id] ?? 0.0;

        $variationSiblingsPositive = $tousLesProduits->where('gamme', $produit->gamme)
            ->reject(fn (Product $p): bool => $p->id === $produit->id)
            ->sum(fn (Product $p): float => max(0.0, $variationParProduit[$p->id] ?? 0.0));

        return $this->absorptionAnalyzer->analyser($variationEntite, $variationSiblingsPositive, $seuil);
    }

    /**
     * Shared gamme/marque/global analysis (Phase 2 §5) — same simplified
     * recommendation context CommercialActionRecommender receives for any of
     * the three (aggregated churn only; see class docblock for why the
     * fuller per-product signals don't aggregate cleanly).
     *
     * @param  array<int, array<array{date: DateTimeImmutable, quantite: float}>>  $historiqueParProduit
     * @return ?array{libelle: string, product: null, situation: \App\Services\Commercial\Results\SousPerformanceResult, recommandation: \App\Services\Commercial\Results\RecommandationCommercialeResult, absorption: ?AbsorptionResult, niveauAutorisationRequis: ?NiveauAutorisation}
     */
    private function analyserScopeAgrege(
        Company $company,
        string $portee,
        string $reference,
        string $libelle,
        $produitsScope,
        array $historiqueParProduit,
        CompanySettings $settings,
        CarbonImmutable $dateReference,
        CarbonImmutable $debutMois,
        int $joursEcoules,
        int $joursTotalMois,
        float $budgetRestant,
        ?AbsorptionResult $absorption,
    ): ?array {
        $ids = $produitsScope->pluck('id');

        if ($ids->isEmpty()) {
            return null;
        }

        $historiqueAgrege = [];
        foreach ($ids as $id) {
            $historiqueAgrege = array_merge($historiqueAgrege, $historiqueParProduit[$id] ?? []);
        }

        [$quantiteRealisee, $montantRealisee] = $this->realiseDepuis($company, $ids->all(), $debutMois, $dateReference);

        $objectif = $this->objectifScope($company, $portee, $reference, $debutMois, $joursEcoules, $joursTotalMois);

        $hebdo = $this->agregerHebdomadaire($historiqueAgrege, $dateReference);

        // Pas de signal prévision au-dessus du grain produit — voir le docblock de la classe.
        $resultat = $this->sousPerformanceAnalyzer->analyser(
            $libelle,
            $hebdo,
            (float) $settings->seuil_baisse_significative_pourcentage,
            (int) $settings->seuil_baisse_duree_semaines,
            $quantiteRealisee,
            $montantRealisee,
            $objectif,
            (float) $settings->seuil_retard_objectif_pourcentage,
            null,
            (float) $settings->seuil_ecart_prevision_pourcentage,
        );

        if ($resultat->situation === SituationSousPerformance::Aucune) {
            return null;
        }

        $contexte = new CommercialContextInput(
            niveauDlcLePlusUrgent: null,
            rotationQuasiNulle: false,
            couvertureJours: null,
            margeActuellePourcentage: null,
            referencesGammeEnBaisseCount: 0,
            zoneConcentreeEnBaisse: null,
            canalConcentreEnBaisse: null,
            churn: $this->churnScope($company, $ids->all(), $dateReference),
            montantRealiseePeriodeDh: $montantRealisee,
            valeurStockDisponibleDh: $this->valeurStockDisponible($company, $ids->all()),
        );

        $recommandation = $this->recommender->recommander(
            $contexte,
            (float) $settings->marge_minimale_pourcentage,
            (float) $settings->remise_maximale_pourcentage,
            $budgetRestant,
            $dateReference,
        );

        return [
            'libelle' => $libelle,
            'product' => null,
            'situation' => $resultat,
            'recommandation' => $recommandation,
            'absorption' => $absorption,
            'niveauAutorisationRequis' => $this->niveauAutorisationRequis($recommandation, $settings),
        ];
    }

    /**
     * @param  int|array<int, int>  $productIdOrIds
     * @return array{0: float, 1: float} [quantité, montant DH]
     */
    private function realiseDepuis(Company $company, $productIdOrIds, CarbonImmutable $debutMois, CarbonImmutable $dateReference): array
    {
        $query = Sale::where('company_id', $company->id)
            ->whereDate('date_vente', '>=', $debutMois->toDateString())
            ->whereDate('date_vente', '<=', $dateReference->toDateString());

        is_array($productIdOrIds) ? $query->whereIn('product_id', $productIdOrIds) : $query->where('product_id', $productIdOrIds);

        $ligne = $query->selectRaw('SUM(quantite) as qte, SUM(montant) as mnt')->first();

        return [(float) ($ligne->qte ?? 0.0), (float) ($ligne->mnt ?? 0.0)];
    }

    private function objectifProduit(Company $company, Product $produit, CarbonImmutable $debutMois, int $joursEcoules, int $joursTotalMois): ?ObjectifPeriodeInput
    {
        $target = SalesTarget::where('company_id', $company->id)
            ->where('portee', 'produit')
            ->where('portee_reference', (string) $produit->id)
            ->whereDate('periode', $debutMois->toDateString())
            ->first();

        return $this->versObjectifInput($target, $joursEcoules, $joursTotalMois);
    }

    /**
     * Generic gamme/marque/global objectif lookup — `portee_reference` for
     * `global` is the literal string 'global', matching
     * App\Http\Controllers\SalesTargetController::store()'s own convention.
     */
    private function objectifScope(Company $company, string $portee, string $reference, CarbonImmutable $debutMois, int $joursEcoules, int $joursTotalMois): ?ObjectifPeriodeInput
    {
        $target = SalesTarget::where('company_id', $company->id)
            ->where('portee', $portee)
            ->where('portee_reference', $reference)
            ->whereDate('periode', $debutMois->toDateString())
            ->first();

        return $this->versObjectifInput($target, $joursEcoules, $joursTotalMois);
    }

    private function versObjectifInput(?SalesTarget $target, int $joursEcoules, int $joursTotalMois): ?ObjectifPeriodeInput
    {
        if ($target === null) {
            return null;
        }

        return new ObjectifPeriodeInput(
            quantiteCible: $target->quantite_cible !== null ? (float) $target->quantite_cible : null,
            montantCibleDh: $target->montant_cible_dh !== null ? (float) $target->montant_cible_dh : null,
            joursEcoulesDansLaPeriode: $joursEcoules,
            joursTotalPeriode: $joursTotalMois,
        );
    }

    private function ecartPrevisionRecent(Company $company, int $productId, CarbonImmutable $dateReference): ?float
    {
        $snapshot = ForecastSnapshot::where('company_id', $company->id)
            ->where('product_id', $productId)
            ->whereNotNull('ecart_pourcentage')
            ->where('evalue_le', '>=', $dateReference->copy()->subDays(self::JOURS_FRAICHEUR_PREVISION_MAX))
            ->orderByDesc('evalue_le')
            ->first();

        return $snapshot !== null ? (float) $snapshot->ecart_pourcentage : null;
    }

    private function niveauDlcLePlusUrgent(Company $company, int $productId): ?DlcEscalationLevel
    {
        $assessment = DlcRiskAssessment::where('company_id', $company->id)
            ->where('product_id', $productId)
            ->get()
            ->sortByDesc(fn (DlcRiskAssessment $a) => $a->niveau_escalade->rang())
            ->first();

        return $assessment?->niveau_escalade;
    }

    private function rotationQuasiNulle(Company $company, int $productId): bool
    {
        return StockClassification::where('company_id', $company->id)
            ->where('product_id', $productId)
            ->where('statut', StockClassificationStatus::RotationFaible->value)
            ->exists();
    }

    /**
     * @param  array<array{date: DateTimeImmutable, quantite: float}>  $historique
     */
    private function couvertureJours(Company $company, Product $produit, array $historique, CarbonImmutable $dateReference): ?float
    {
        $stockDisponible = (float) StockItem::where('company_id', $company->id)
            ->where('product_id', $produit->id)
            ->sum('quantite_disponible');

        $vitesse = $this->velocityCalculator->calculer($historique, $dateReference);
        $couverture = $this->coverageCalculator->calculer($stockDisponible, $vitesse);

        return $couverture->joursDeCouverture;
    }

    /**
     * Current stock value at cost (quantité disponible × prix d'achat),
     * summed across the given products — sizes the "liquidation"
     * recommendation's impact (see CommercialContextInput::
     * $valeurStockDisponibleDh's docblock for why this is deliberately NOT
     * period sales revenue).
     *
     * @param  array<int, int>  $productIds
     */
    private function valeurStockDisponible(Company $company, array $productIds): float
    {
        $prixAchatParProduit = Product::whereIn('id', $productIds)->pluck('prix_achat', 'id');

        $quantiteParProduit = StockItem::where('company_id', $company->id)
            ->whereIn('product_id', $productIds)
            ->selectRaw('product_id, SUM(quantite_disponible) as total')
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        $valeur = 0.0;
        foreach ($productIds as $id) {
            $valeur += (float) ($quantiteParProduit[$id] ?? 0.0) * (float) ($prixAchatParProduit[$id] ?? 0.0);
        }

        return $valeur;
    }

    private function margePourcentage(Product $produit): ?float
    {
        $prixVente = (float) $produit->prix_vente;

        if ($prixVente <= 0.0) {
            return null;
        }

        return (($prixVente - (float) $produit->prix_achat) / $prixVente) * 100.0;
    }

    /**
     * @return ?string  The zone or canal (per `$champ`) responsible for the
     *                  bulk of a recent-window decline, or null if the
     *                  decline (if any) isn't concentrated on one.
     */
    private function localisationConcentree(Company $company, int $productId, CarbonImmutable $dateReference, string $champ): ?string
    {
        $finRecent = $dateReference;
        $debutRecent = $finRecent->subDays(29);
        $finBaseline = $debutRecent->subDay();
        $debutBaseline = $finBaseline->subDays(29);

        $recent = $this->ventesParChamp($company, $productId, $debutRecent, $finRecent, $champ);
        $baseline = $this->ventesParChamp($company, $productId, $debutBaseline, $finBaseline, $champ);

        if ($recent->isEmpty() || $baseline->isEmpty()) {
            return null;
        }

        // The single localisation with the largest ABSOLUTE drop vs.
        // baseline, only reported when it alone accounts for most of the
        // total drop (>= 60%) — otherwise the decline is spread out, not
        // concentrated, and this signal stays silent.
        $totalRecent = $recent->sum();
        $totalBaseline = $baseline->sum();
        $baisseTotale = $totalBaseline - $totalRecent;

        if ($baisseTotale <= 0.0) {
            return null;
        }

        $pireLocalisation = null;
        $pireBaisse = 0.0;

        foreach ($baseline as $localisation => $montantBaseline) {
            $montantRecent = (float) ($recent[$localisation] ?? 0.0);
            $baisse = $montantBaseline - $montantRecent;

            if ($baisse > $pireBaisse) {
                $pireBaisse = $baisse;
                $pireLocalisation = $localisation;
            }
        }

        if ($pireLocalisation !== null && $pireBaisse >= 0.6 * $baisseTotale) {
            return (string) $pireLocalisation;
        }

        return null;
    }

    /**
     * @return \Illuminate\Support\Collection<string, float>
     */
    private function ventesParChamp(Company $company, int $productId, CarbonImmutable $debut, CarbonImmutable $fin, string $champ)
    {
        return Sale::where('company_id', $company->id)
            ->where('product_id', $productId)
            ->whereDate('date_vente', '>=', $debut->toDateString())
            ->whereDate('date_vente', '<=', $fin->toDateString())
            ->selectRaw("{$champ} as localisation, SUM(montant) as total")
            ->groupBy('localisation')
            ->pluck('total', 'localisation');
    }

    private function churnProduit(Company $company, int $productId, CarbonImmutable $dateReference): CustomerChurnResult
    {
        return $this->churnDetector->detecter(
            $this->historiqueAchatsParClient($company, [$productId], $dateReference),
            $dateReference->toDateTimeImmutable(),
        );
    }

    /**
     * @param  array<int, int>  $productIds
     */
    private function churnScope(Company $company, array $productIds, CarbonImmutable $dateReference): CustomerChurnResult
    {
        return $this->churnDetector->detecter(
            $this->historiqueAchatsParClient($company, $productIds, $dateReference),
            $dateReference->toDateTimeImmutable(),
        );
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, array{customerId: int, customerNom: string, achats: list<array{date: DateTimeImmutable, montant: float}>}>
     */
    private function historiqueAchatsParClient(Company $company, array $productIds, CarbonImmutable $dateReference): array
    {
        $depuis = $dateReference->copy()->subMonths(6)->toDateString();

        $ventes = Sale::where('company_id', $company->id)
            ->whereIn('product_id', $productIds)
            ->whereNotNull('customer_id')
            ->whereDate('date_vente', '>=', $depuis)
            ->whereDate('date_vente', '<=', $dateReference->toDateString())
            ->select('customer_id', 'date_vente', 'montant')
            ->get();

        if ($ventes->isEmpty()) {
            return [];
        }

        $noms = Customer::whereIn('id', $ventes->pluck('customer_id')->unique())->pluck('nom', 'id');

        $parClient = [];
        foreach ($ventes as $vente) {
            $parClient[$vente->customer_id]['customerId'] = $vente->customer_id;
            $parClient[$vente->customer_id]['customerNom'] = $noms[$vente->customer_id] ?? "Client #{$vente->customer_id}";
            $parClient[$vente->customer_id]['achats'][] = [
                'date' => new DateTimeImmutable($vente->date_vente->format('Y-m-d')),
                'montant' => (float) $vente->montant,
            ];
        }

        return array_values($parClient);
    }

    /**
     * Decrements the run's remaining promotional-budget envelope by a
     * recommendation's estimated impact, but only when the chosen action
     * actually spends it (ActionCommerciale::estPayante()) — Liquidation,
     * AnimationCommerciale and RelanceClients never touch the budget.
     *
     * This is a PER-RUN counter, not a persisted monthly ledger: there is no
     * "recommendation accepted and executed" tracking yet (Prompt 20 §6,
     * deferred), so there is nothing to durably debit across nights. What
     * this DOES guarantee: within a single night's sweep, the recommender
     * never proposes more in discount-based actions, cumulatively, than the
     * month's configured envelope could ever cover — once exhausted for
     * this run, every subsequent product/gamme falls back to a free action
     * (see CommercialActionRecommender::reductionTarifaire()).
     */
    private function decrementerBudget(float $budgetRestant, RecommandationCommercialeResult $recommandation): float
    {
        if (! $recommandation->action->estPayante()) {
            return $budgetRestant;
        }

        return max(0.0, $budgetRestant - $recommandation->impactEstimeDh);
    }
}
