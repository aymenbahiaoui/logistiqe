<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\StockClassification;
use App\Services\Achats\SupplierLeadTimeEstimator;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\StockAlertGenerator;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Forecasting\DemandForecaster;
use App\Services\Forecasting\StockoutRiskComposer;
use App\Services\Inventory\StockClassificationInput;
use App\Services\Inventory\StockClassifier;
use App\Services\Logistics\Confidence;
use App\Services\Logistics\ReorderPointCalculator;
use App\Services\Logistics\Results\RotationResult;
use App\Services\Logistics\Results\SupplierReliabilityResult;
use App\Services\Logistics\RotationCalculator;
use App\Services\Logistics\SalesVelocityCalculator;
use App\Services\Logistics\StockCoverageCalculator;
use App\Services\Logistics\SupplierReliabilityScorer;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Computes and upserts `stock_classifications` rows for one company —
 * either for the given list of product ids, or for every active product in
 * that company when $productIds is null.
 *
 * This is the ONLY place in Agent Stock's feature area that touches
 * Eloquent: every actual decision lives in the pure
 * App\Services\Inventory\StockClassifier (composing App\Services\Logistics
 * / App\Services\Forecasting via their existing calculators — never
 * re-implementing their math), mirroring the split already used by
 * App\Console\Commands\RunForecastCommand between Eloquent-assembly and
 * pure calculation.
 *
 * ## Dedup / debounce strategy
 *
 * Implements ShouldBeUniqueUntilProcessing, keyed by company id + the
 * sorted product id list (or "all" for a company-wide recompute). A burst
 * of dispatches for the SAME scope — e.g. many stock movements on the same
 * product during a bulk import, each triggering
 * App\Observers\StockMovementObserver — collapses into a single queued
 * execution instead of one redundant recompute per movement. This uses
 * Laravel's built-in cache-lock-backed unique-job mechanism rather than a
 * process-local static flag or a session guard: a static flag would be
 * unreliable across separate queue-worker processes (and could wrongly
 * suppress a later, legitimate dispatch once a long-lived worker reuses the
 * same PHP process for unrelated jobs), and a session guard doesn't apply
 * here at all since imports run inside a queued job, not an HTTP session.
 * The lock is released as soon as processing STARTS (not when it
 * finishes), so a fresh movement arriving mid-recompute still gets its own
 * follow-up run instead of being silently dropped.
 */
class RecalculateStockClassification implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Fallback supplier lead time (days) when a product has no supplier on record. */
    private const DELAI_FOURNISSEUR_DEFAUT_JOURS = 7;

    /** Days of sales history pulled per product for velocity / reorder-point / rotation inputs. */
    private const HISTORIQUE_JOURS = 400;

    public int $uniqueFor = 3600;

    /**
     * @param  array<int, int>|null  $productIds  null = every active product for the company.
     */
    public function __construct(
        public readonly int $companyId,
        public readonly ?array $productIds = null,
    ) {}

    public function uniqueId(): string
    {
        if ($this->productIds === null) {
            return "{$this->companyId}:all";
        }

        $ids = $this->productIds;
        sort($ids);

        return "{$this->companyId}:".implode(',', $ids);
    }

    public function handle(
        SalesVelocityCalculator $velocityCalculator,
        StockCoverageCalculator $coverageCalculator,
        ReorderPointCalculator $reorderPointCalculator,
        RotationCalculator $rotationCalculator,
        SupplierReliabilityScorer $reliabilityScorer,
        SupplierLeadTimeEstimator $leadTimeEstimator,
        DemandForecaster $forecaster,
        StockoutRiskComposer $stockoutComposer,
        StockClassifier $classifier,
        ExecutiveSummaryCacheVersion $cacheVersion,
    ): void {
        $company = Company::find($this->companyId);

        if ($company === null) {
            return;
        }

        $settings = CompanySettings::forCompany($this->companyId);

        $tousLesActifs = Product::where('company_id', $this->companyId)->where('actif', true)->get();

        if ($tousLesActifs->isEmpty()) {
            return;
        }

        $aTraiter = $this->productIds === null
            ? $tousLesActifs
            : $tousLesActifs->whereIn('id', $this->productIds)->values();

        if ($aTraiter->isEmpty()) {
            return;
        }

        $dateReference = CarbonImmutable::now()->startOfDay();

        // RotationCalculator's ABC classification is inherently relative to
        // the WHOLE portfolio (cumulative CA share), so it is always
        // computed from every active product in the company, regardless of
        // which subset is being (re)persisted this run — a partial
        // recompute must not skew the ABC ranks read back for the untouched
        // products.
        $rotationParProduit = $rotationCalculator->calculer($this->donneesRotation($tousLesActifs));

        foreach ($aTraiter as $produit) {
            $this->classerEtEnregistrer(
                $company,
                $produit,
                $settings,
                $rotationParProduit,
                $dateReference,
                $velocityCalculator,
                $coverageCalculator,
                $reorderPointCalculator,
                $reliabilityScorer,
                $leadTimeEstimator,
                $forecaster,
                $stockoutComposer,
                $classifier,
            );
        }

        // Perimeter-scoped on purpose (see App\Services\Alerts\AlertGenerator
        // and App\Services\Alerts\AlertEngine's docblocks): only the product
        // ids this run just (re)classified may have their Agent Stock alerts
        // auto-resolved. A single-product recompute (the common case,
        // triggered by App\Observers\StockMovementObserver after one stock
        // movement) must never wrongly auto-resolve some OTHER, untouched
        // product's still-valid alert just because this run didn't mention
        // it.
        app(AlertEngine::class)->executer($company, new StockAlertGenerator, $aTraiter->pluck('id')->all());

        // Agent Exécutif: this run just changed `stock_classifications`
        // (taux de rupture/surstock, DLC-proche %) and possibly Agent
        // Stock's `alerts` rows above — both feed
        // ExecutiveSummaryService::resumer()'s cached bundle. This is the
        // ONLY place AlertEngine::executer() runs for Agent Stock, so a
        // separate hook on AlertEngine itself would be redundant with this
        // one.
        $cacheVersion->invalider($this->companyId);
    }

    /**
     * @param  array<string, RotationResult>  $rotationParProduit
     */
    private function classerEtEnregistrer(
        Company $company,
        Product $produit,
        CompanySettings $settings,
        array $rotationParProduit,
        CarbonImmutable $dateReference,
        SalesVelocityCalculator $velocityCalculator,
        StockCoverageCalculator $coverageCalculator,
        ReorderPointCalculator $reorderPointCalculator,
        SupplierReliabilityScorer $reliabilityScorer,
        SupplierLeadTimeEstimator $leadTimeEstimator,
        DemandForecaster $forecaster,
        StockoutRiskComposer $stockoutComposer,
        StockClassifier $classifier,
    ): void {
        $historique = $this->historiqueVentes($company->id, $produit->id, $dateReference);

        $vitesse = $velocityCalculator->calculer($historique, $dateReference);
        $stockDisponible = (float) $produit->totalStockDisponible();
        $couverture = $coverageCalculator->calculer($stockDisponible, $vitesse);

        [$fiabilite, $delaiFournisseur] = $this->fiabiliteEtDelaiFournisseur($company, $produit, $reliabilityScorer, $leadTimeEstimator);

        $pointDeCommande = $reorderPointCalculator->calculer($vitesse, $historique, $delaiFournisseur, $fiabilite, $dateReference);
        $prevision90 = $forecaster->prevoir($historique, 90, $dateReference);
        $risqueRupture = $stockoutComposer->composer($stockDisponible, $couverture, $pointDeCommande, $prevision90, $dateReference);

        $rotation = $rotationParProduit[(string) $produit->id] ?? new RotationResult(
            tauxRotation: null,
            classeABC: 'C',
            contributionCaPourcentage: 0.0,
            confidence: Confidence::Faible,
            explication: 'Ce produit n\'a pas pu être classé (donnée absente du calcul de rotation du portefeuille).',
        );

        $input = new StockClassificationInput(
            stockDisponible: $stockDisponible,
            couverture: $couverture,
            pointDeCommande: $pointDeCommande,
            rotation: $rotation,
            risqueRupture: $risqueRupture,
            joursAvantDlcLaPlusProche: $this->joursAvantDlcLaPlusProche($produit, $dateReference),
            supplierId: $produit->supplier_id,
            prixAchat: (float) $produit->prix_achat,
            seuilStockFaibleJoursCouverture: $settings->seuil_stock_faible_jours_couverture,
            seuilSurstockJoursCouverture: $settings->seuil_surstock_jours_couverture,
            seuilDlcJoursAvantPeremption: $settings->seuil_dlc_jours_avant_peremption,
            rotationFaibleClasseAbc: $settings->rotation_faible_classe_abc,
        );

        $resultat = $classifier->classer($input);

        StockClassification::updateOrCreate(
            ['company_id' => $company->id, 'product_id' => $produit->id],
            [
                'statut' => $resultat->statut->value,
                'raison' => $resultat->raison,
                'action_recommandee' => $resultat->actionRecommandee,
                'echeance' => $resultat->echeance?->format('Y-m-d'),
                'quantite_suggeree' => $resultat->quantiteSuggeree,
                'fournisseur_suggere_id' => $resultat->fournisseurSuggereId,
                'cout_estime' => $resultat->coutEstime,
                'confiance' => $resultat->confidence->value,
                'calcule_le' => $dateReference,
            ],
        );
    }

    /**
     * Builds RotationCalculator's whole-portfolio input from every active
     * product: chiffreAffaires = sum of Sale.montant over the trailing
     * HISTORIQUE_JOURS days (a recency-focused revenue proxy, consistent
     * with the rest of this feature's "recent behaviour matters most"
     * philosophy); stockMoyen = the product's CURRENT total available stock
     * (a proxy — the schema keeps no historical daily stock snapshot to
     * average over, an accepted limitation, same spirit as
     * RunForecastCommand's documented incident-tracking gap);
     * coutMoyenUnitaire = prix_achat.
     *
     * @param  \Illuminate\Support\Collection<int, Product>  $produits
     * @return array<string, array{chiffreAffaires: float, stockMoyen: float, coutMoyenUnitaire: float}>
     */
    private function donneesRotation($produits): array
    {
        $depuis = CarbonImmutable::now()->subDays(self::HISTORIQUE_JOURS)->toDateString();
        $productIds = $produits->pluck('id');

        $chiffreAffairesParProduit = Sale::whereIn('product_id', $productIds)
            ->where('date_vente', '>=', $depuis)
            ->selectRaw('product_id, SUM(montant) as total')
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        $donnees = [];

        foreach ($produits as $produit) {
            $donnees[(string) $produit->id] = [
                'chiffreAffaires' => (float) ($chiffreAffairesParProduit[$produit->id] ?? 0.0),
                'stockMoyen' => (float) $produit->totalStockDisponible(),
                'coutMoyenUnitaire' => (float) $produit->prix_achat,
            ];
        }

        return $donnees;
    }

    /**
     * @return array<array{date: DateTimeImmutable, quantite: float}>
     */
    private function historiqueVentes(int $companyId, int $productId, CarbonImmutable $dateReference): array
    {
        $depuis = $dateReference->subDays(self::HISTORIQUE_JOURS)->toDateString();

        return Sale::where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('date_vente', '>=', $depuis)
            ->select('date_vente', 'quantite')
            ->get()
            ->map(static fn (Sale $vente): array => [
                'date' => new DateTimeImmutable($vente->date_vente->format('Y-m-d')),
                'quantite' => (float) $vente->quantite,
            ])
            ->all();
    }

    /**
     * Mirrors App\Console\Commands\RunForecastCommand::fiabiliteEtDelaiFournisseur()
     * — same duplication precedent this codebase already established for
     * fiabiliteFournisseur() before this task. `incident` now reflects the
     * real App\Models\PurchaseOrderLine data (an order counts as having an
     * incident when ANY of its lines does), closing the gap this method used
     * to hardcode as `false`. The lead time fed into ReorderPointCalculator
     * is now the real, observed "boucle fermée" figure from
     * App\Services\Achats\SupplierLeadTimeEstimator when enough completed-
     * order history exists, falling back to the announced
     * `delai_annonce_jours` otherwise.
     *
     * @return array{0: SupplierReliabilityResult, 1: int}
     */
    private function fiabiliteEtDelaiFournisseur(
        Company $company,
        Product $produit,
        SupplierReliabilityScorer $scorer,
        SupplierLeadTimeEstimator $leadTimeEstimator,
    ): array {
        if ($produit->supplier_id === null) {
            return [$scorer->calculer([]), self::DELAI_FOURNISSEUR_DEFAUT_JOURS];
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

        $fiabilite = $scorer->calculer($commandesFiabilite);

        $commandesDelai = $commandes
            ->map(fn (PurchaseOrder $commande): array => [
                'dateCommande' => new DateTimeImmutable($commande->date_commande->format('Y-m-d')),
                'dateReceptionReelle' => $commande->date_reception_reelle !== null
                    ? new DateTimeImmutable($commande->date_reception_reelle->format('Y-m-d'))
                    : null,
            ])
            ->values()
            ->all();

        $delaiReelConstate = $leadTimeEstimator->estimer($commandesDelai);

        $delaiFournisseur = $delaiReelConstate !== null
            ? (int) round($delaiReelConstate)
            : ($produit->supplier?->delai_annonce_jours ?? self::DELAI_FOURNISSEUR_DEFAUT_JOURS);

        return [$fiabilite, $delaiFournisseur];
    }

    /**
     * Days from the reference date to the nearest upcoming DLC among this
     * product's stock items (the worst-case lot drives the classification —
     * see StockClassifier). Null when no stock item carries a DLC.
     */
    private function joursAvantDlcLaPlusProche(Product $produit, CarbonImmutable $dateReference): ?int
    {
        $dlcs = $produit->stockItems()->whereNotNull('dlc')->pluck('dlc');

        if ($dlcs->isEmpty()) {
            return null;
        }

        $plusProche = null;

        foreach ($dlcs as $dlc) {
            $dlcDate = CarbonImmutable::parse($dlc)->startOfDay();
            $jours = (int) floor(($dlcDate->timestamp - $dateReference->timestamp) / 86400);

            if ($plusProche === null || $jours < $plusProche) {
                $plusProche = $jours;
            }
        }

        return $plusProche;
    }
}
