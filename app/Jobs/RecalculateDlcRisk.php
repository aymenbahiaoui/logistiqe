<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\DlcRiskAssessment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockItem;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\DlcAlertGenerator;
use App\Services\Dlc\DlcLotAnalysisInput;
use App\Services\Dlc\DlcRiskAnalyzer;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Logistics\SalesVelocityCalculator;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Computes and upserts `dlc_risk_assessments` rows for one company — either
 * for the lots belonging to the given list of product ids, or for every
 * perishable active product in that company when $productIds is null.
 *
 * The ONLY place in this feature area that touches Eloquent: the actual
 * per-lot decision lives in the pure App\Services\Dlc\DlcRiskAnalyzer
 * (composing App\Services\Logistics\SalesVelocityCalculator via its already
 * -computed output, never re-implementing its math) — mirrors the exact
 * same architectural split already used by
 * App\Jobs\RecalculateStockClassification for Agent Stock.
 *
 * ## Trigger points (mirrors RecalculateStockClassification's wiring)
 *
 * - App\Observers\StockMovementObserver, after every stock movement (scoped
 *   to that one product).
 * - App\Jobs\ProcessDataImport, after an import completes (scoped to the
 *   affected products, or company-wide for 'produits'/'fournisseurs' —
 *   exact same fallback rule already documented there).
 * - App\Console\Commands\RecalculateDlcCommand, nightly, company-wide
 *   ($productIds = null) — the natural place for a full sweep, since a
 *   lot's `joursRestants` shrinks every day even with zero stock movements.
 *
 * ## Dedup / debounce + perimeter scoping
 *
 * Same ShouldBeUniqueUntilProcessing strategy, and the same perimeter
 * -scoped AlertEngine call, as RecalculateStockClassification — see that
 * class's docblock for the full rationale. The perimeter passed to
 * AlertEngine is the set of STOCK ITEM ids belonging to the processed
 * products (not product ids): App\Services\Alerts\Generators\
 * DlcAlertGenerator's alertable is the StockItem (the lot), not the
 * Product, so "the same" alert across runs is matched at lot granularity
 * (see that generator's docblock for why).
 */
class RecalculateDlcRisk implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Days of sales history pulled per product for the velocity input — matches RecalculateStockClassification. */
    private const HISTORIQUE_JOURS = 400;

    public int $uniqueFor = 3600;

    /**
     * @param  array<int, int>|null  $productIds  null = every perishable active product for the company.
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
        DlcRiskAnalyzer $analyzer,
        ExecutiveSummaryCacheVersion $cacheVersion,
    ): void {
        $company = Company::find($this->companyId);

        if ($company === null) {
            return;
        }

        $produitsQuery = Product::where('company_id', $this->companyId)
            ->where('actif', true)
            ->where('perissable', true);

        if ($this->productIds !== null) {
            $produitsQuery->whereIn('id', $this->productIds);
        }

        $produits = $produitsQuery->get();

        if ($produits->isEmpty()) {
            return;
        }

        $settings = CompanySettings::forCompany($this->companyId);
        $dateReference = CarbonImmutable::now()->startOfDay();

        // Every stock item belonging to these products — including lots
        // that no longer qualify (no DLC, or emptied out) — forms the
        // AlertEngine perimeter, so a lot that just stopped qualifying gets
        // its now-stale alert auto-resolved rather than silently ignored.
        $stockItemIdsPerimetre = [];

        foreach ($produits as $produit) {
            $vitesse = $velocityCalculator->calculer(
                $this->historiqueVentes($company->id, $produit->id, $dateReference),
                $dateReference,
            );

            $lots = StockItem::where('company_id', $company->id)
                ->where('product_id', $produit->id)
                ->get();

            foreach ($lots as $lot) {
                $stockItemIdsPerimetre[] = $lot->id;

                $qualifie = $lot->dlc !== null && (float) $lot->quantite_disponible > 0.0;

                if (! $qualifie) {
                    // No longer (or never) an "at risk" lot: drop any stale
                    // assessment row rather than leaving outdated numbers
                    // behind for something that isn't at risk anymore.
                    DlcRiskAssessment::where('company_id', $company->id)
                        ->where('stock_item_id', $lot->id)
                        ->delete();

                    continue;
                }

                $input = new DlcLotAnalysisInput(
                    stockItemId: $lot->id,
                    productId: $produit->id,
                    productDesignation: $produit->designation,
                    quantiteDisponible: (float) $lot->quantite_disponible,
                    dlc: new DateTimeImmutable($lot->dlc->format('Y-m-d')),
                    vitesseVenteRetenue: $vitesse->vitesseRetenue,
                    confidenceVitesse: $vitesse->confidence,
                    prixAchat: (float) $produit->prix_achat,
                    seuilRatioPromotion: $settings->seuil_dlc_ratio_promotion,
                    seuilRatioDestockage: $settings->seuil_dlc_ratio_destockage,
                    seuilRatioLiquidation: $settings->seuil_dlc_ratio_liquidation,
                );

                $resultat = $analyzer->analyser($input, $dateReference);

                DlcRiskAssessment::updateOrCreate(
                    ['company_id' => $company->id, 'stock_item_id' => $lot->id],
                    [
                        'product_id' => $produit->id,
                        'jours_restants' => $resultat->joursRestants,
                        'jours_necessaires' => $resultat->joursNecessaires,
                        'ratio' => $resultat->ratio,
                        'niveau_escalade' => $resultat->niveauEscalade->value,
                        'quantite_non_ecoulee' => $resultat->quantiteNonEcoulee,
                        'valeur_a_risque' => $resultat->valeurARisque,
                        'confiance' => $resultat->confidence->value,
                        'explication' => $resultat->explication,
                        'action_recommandee' => $resultat->actionRecommandee,
                        'calcule_le' => $dateReference,
                    ],
                );
            }
        }

        // Perimeter-scoped on purpose, exactly like
        // RecalculateStockClassification's own AlertEngine call: a
        // single-product recompute must never auto-resolve some OTHER,
        // untouched lot's still-valid DLC alert.
        app(AlertEngine::class)->executer($company, new DlcAlertGenerator, $stockItemIdsPerimetre);

        // Agent Exécutif: this run just changed `dlc_risk_assessments` and
        // possibly the DLC alerts above, both of which feed
        // ExecutiveSummaryService::resumer()'s cached bundle (the "pertes
        // DLC évitées" KPI in particular reads DlcRiskAssessment indirectly
        // via dlc_loss_history, refreshed by the nightly sweep).
        $cacheVersion->invalider($this->companyId);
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
}
