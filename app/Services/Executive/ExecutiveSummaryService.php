<?php

namespace App\Services\Executive;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Enums\StockClassificationStatus;
use App\Models\Alert;
use App\Models\AlertHistoryEntry;
use App\Models\DlcLossHistoryEntry;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockClassification;
use App\Models\StockItem;
use App\Services\Executive\Results\ComparaisonPeriodeResult;
use App\Services\Executive\Results\ExecutiveSummaryResult;
use App\Services\Executive\Results\KpiExecutifResult;
use App\Services\Executive\Results\PertesDlcEviteesResult;
use App\Services\Executive\Results\TopAlerteResult;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Logistics\RotationCalculator;
use App\Services\Logistics\SalesVelocityCalculator;
use App\Services\Logistics\StockCoverageCalculator;
use App\Services\Narrative\NarrativeService;
use App\Services\Roi\RoiSummaryService;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Agent Exécutif — aggregates the handful of cross-cutting KPIs a company's
 * dirigeant sees on the "page d'accueil" (resources/js/Pages/Dashboard.jsx ->
 * LogisticsDashboard.jsx when role === "company", the default — see
 * App\Http\Controllers\DashboardController).
 *
 * ## Period convention
 *
 * Trailing 30 days vs. the immediately preceding 30-day window. This matches
 * the wording ALREADY baked into the frozen frontend's mock data — the
 * revenue card's own label in resources/js/data/dashboardData.js is
 * literally "Chiffre d'affaires (30 jours)" — rather than inventing a
 * different convention (e.g. calendar month) that would make that label
 * inaccurate.
 *
 * ## Consumes, does not recompute
 *
 * Never re-implements App\Services\Logistics / App\Services\Inventory /
 * App\Services\Alerts business logic — it aggregates/queries what those
 * features already computed and persisted (`stock_classifications`,
 * `alerts`), and reuses the pure Logistics calculators (RotationCalculator,
 * SalesVelocityCalculator, StockCoverageCalculator) exactly as they already
 * exist, batch-fed to avoid N+1 database queries (a handful of grouped
 * queries regardless of portfolio size; the calculators themselves are then
 * looped over in plain PHP — see the mission spec: that's fine, the
 * constraint is no N+1 *database* queries).
 *
 * ## Caching
 *
 * `resumer()` (the full, heavier bundle — taux de rupture/surstock, rotation
 * et couverture moyennes, pertes DLC évitées, top alertes, narrative) is
 * wrapped in `Cache::remember()` keyed by company + period + a versioned
 * counter (see ExecutiveSummaryCacheVersion — CACHE_STORE=database doesn't
 * support tags). `chiffreAffairesPeriode()` (the CA card) is deliberately
 * NOT cached: it's a single cheap aggregate query pair, and it's the
 * headline number a dirigeant looks at first — caching it would only save a
 * trivial query cost while adding a staleness risk to the number that
 * matters most.
 */
final class ExecutiveSummaryService
{
    /** Trailing-window length, in days, for both the current and comparison periods. */
    private const PERIODE_JOURS = 30;

    /**
     * Mirrors SalesVelocityCalculator::FENETRE_MAX_JOURS (private there):
     * the retained sales velocity never looks back further than this many
     * days, so the raw sales fetch for rotation/coverage never needs to
     * reach back further than this, plus the 30-day offset needed to also
     * evaluate the PRIOR period's velocity with no lookahead.
     */
    private const FENETRE_VELOCITE_JOURS = 90;

    /** Matches the frozen AlertsPanel mock's alertsFeed array length. */
    private const TOP_ALERTES_LIMITE = 5;

    private const CACHE_TTL_HEURES = 6;

    public function __construct(
        private readonly RotationCalculator $rotationCalculator,
        private readonly SalesVelocityCalculator $velocityCalculator,
        private readonly StockCoverageCalculator $coverageCalculator,
        private readonly NarrativeComposer $narrativeComposer,
        private readonly NarrativeService $narrativeService,
        private readonly ExecutiveSummaryCacheVersion $cacheVersion,
        private readonly RoiSummaryService $roiSummaryService,
    ) {}

    /**
     * The cheap, always-fresh CA KPI — see class docblock on why this isn't
     * cached or bundled into resumer()'s cached payload for the controller's
     * eager prop.
     */
    public function chiffreAffairesPeriode(int $companyId): KpiExecutifResult
    {
        [$debut, $fin] = $this->periodeActuelle();
        [$debutPrecedent, $finPrecedent] = $this->periodePrecedente($debut);

        $actuel = (float) Sale::where('company_id', $companyId)
            ->whereDate('date_vente', '>=', $debut->toDateString())
            ->whereDate('date_vente', '<=', $fin->toDateString())
            ->sum('montant');

        $precedent = (float) Sale::where('company_id', $companyId)
            ->whereDate('date_vente', '>=', $debutPrecedent->toDateString())
            ->whereDate('date_vente', '<=', $finPrecedent->toDateString())
            ->sum('montant');

        return new KpiExecutifResult(
            cle: 'chiffre_affaires',
            label: "Chiffre d'affaires (30 jours)",
            comparaison: ComparaisonPeriodeResult::comparer($actuel, $precedent),
        );
    }

    /**
     * Daily CA totals for the trailing 13 days (RevenueKpiCard's sparkline
     * — its AreaChart has no fixed domain, so raw currency totals plot
     * correctly without normalization). One grouped query.
     *
     * @return array<int, float>
     */
    public function sparklineCaRecente(int $companyId): array
    {
        $fin = CarbonImmutable::now()->startOfDay();
        $debut = $fin->subDays(12);

        // DATE(date_vente) rather than the raw column: `date_vente` is cast
        // as 'date' but the DB may still store a full datetime string (e.g.
        // "2026-09-19 00:00:00" — the exact behaviour depends on the
        // connection/column type), so grouping/comparing on the raw column
        // could silently produce per-timestamp buckets or lexicographic
        // upper-bound mismatches instead of per-CALENDAR-DAY ones. DATE(...)
        // is portable across MySQL and SQLite (this app's test connection).
        $parJour = Sale::where('company_id', $companyId)
            ->whereDate('date_vente', '>=', $debut->toDateString())
            ->whereDate('date_vente', '<=', $fin->toDateString())
            ->selectRaw('DATE(date_vente) as jour, SUM(montant) as total')
            ->groupBy('jour')
            ->pluck('total', 'jour');

        $valeurs = [];
        for ($i = 0; $i < 13; $i++) {
            $jour = $debut->addDays($i)->toDateString();
            $valeurs[] = (float) ($parJour[$jour] ?? 0.0);
        }

        return $valeurs;
    }

    /**
     * The full, cached résumé — taux de rupture/surstock, rotation et
     * couverture moyennes (with their period-over-period comparisons),
     * pertes DLC évitées, top alertes Action requise, and the narrative
     * synthesis.
     */
    public function resumer(int $companyId): ExecutiveSummaryResult
    {
        $version = $this->cacheVersion->version($companyId);
        $cle = sprintf('resume_executif:%d:%s:%d', $companyId, $this->clePeriode(), $version);

        return Cache::remember($cle, now()->addHours(self::CACHE_TTL_HEURES), fn () => $this->calculer($companyId));
    }

    private function calculer(int $companyId): ExecutiveSummaryResult
    {
        [$debut, $fin] = $this->periodeActuelle();
        [$debutPrecedent, $finPrecedent] = $this->periodePrecedente($debut);

        $chiffreAffaires = $this->chiffreAffairesPeriode($companyId);

        $produitsActifs = Product::where('company_id', $companyId)->where('actif', true)->get(['id', 'prix_achat']);

        [$tauxRupture, $tauxSurstock, $pourcentageDlcProche] = $this->tauxParStatut($companyId, $produitsActifs);

        [$rotationMoyenne, $couvertureMoyenne, $couvertureMoyenneActuelleJours] = $this->rotationEtCouverture(
            $companyId,
            $produitsActifs,
            $debut,
            $fin,
            $debutPrecedent,
            $finPrecedent,
        );

        $pertesDlc = $this->pertesDlcEvitees($companyId, $debut, $fin);

        $topAlertes = $this->topAlertes($companyId);

        $sousPerformanceTexte = $this->sousPerformanceTexte($companyId);
        $geographieTexte = $this->geographieTexte($companyId);
        $roiTexte = $this->roiSummaryService->phraseNarrative($companyId);

        $alertePrioritaire = $topAlertes[0] ?? null;

        // Prompt 15 — the LLM only rephrases these already-computed facts
        // (never recomputes or invents anything); NarrativeComposer::composer()
        // with the exact same facts is the gabarit fallback used whenever the
        // LLM is disabled, fails, times out, or returns empty text (see
        // NarrativeService — the app must never depend on the LLM).
        $narrative = $this->narrativeService->raconter(
            $companyId,
            'executif',
            [
                'sous_performance_texte' => $sousPerformanceTexte,
                'geographie_texte' => $geographieTexte,
                'roi_texte' => $roiTexte,
                'couverture_moyenne_jours' => $couvertureMoyenneActuelleJours,
                'pourcentage_dlc_proche' => $pourcentageDlcProche,
                'alerte_prioritaire' => $alertePrioritaire !== null ? [
                    'titre' => $alertePrioritaire->titre,
                    'action_recommandee' => $alertePrioritaire->actionRecommandee,
                    'echeance' => $alertePrioritaire->echeance?->toDateString(),
                ] : null,
                'pertes_dlc_evitees_montant' => $pertesDlc->montant,
            ],
            fn () => $this->narrativeComposer->composer(
                $sousPerformanceTexte,
                $couvertureMoyenneActuelleJours,
                $pourcentageDlcProche,
                $alertePrioritaire,
                $pertesDlc,
                $geographieTexte,
                $roiTexte,
            ),
        );

        return new ExecutiveSummaryResult(
            chiffreAffaires: $chiffreAffaires,
            kpis: [$tauxRupture, $tauxSurstock, $rotationMoyenne, $couvertureMoyenne],
            pertesDlcEvitees: $pertesDlc,
            topAlertes: $topAlertes,
            narrative: $narrative,
            periodeDebut: $debut,
            periodeFin: $fin,
        );
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} [début, fin]
     */
    private function periodeActuelle(): array
    {
        $fin = CarbonImmutable::now()->startOfDay();
        $debut = $fin->subDays(self::PERIODE_JOURS - 1);

        return [$debut, $fin];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} [début, fin]
     */
    private function periodePrecedente(CarbonImmutable $debutActuel): array
    {
        $finPrecedente = $debutActuel->subDay();
        $debutPrecedente = $finPrecedente->subDays(self::PERIODE_JOURS - 1);

        return [$debutPrecedente, $finPrecedente];
    }

    private function clePeriode(): string
    {
        // Folds today's date into the cache key so the trailing-30-day
        // window naturally rolls forward once a day even absent any
        // data-changing event (see ExecutiveSummaryCacheVersion for the
        // complementary, event-driven invalidation).
        return self::PERIODE_JOURS.'j_'.CarbonImmutable::now()->toDateString();
    }

    /**
     * Taux de rupture / taux de surstock (current snapshot only — see
     * ComparaisonPeriodeResult's docblock for why `valeurPrecedente` is
     * `null`/'indisponible' for these two: `stock_classifications` is
     * upsert-latest, so there is no historical rupture/surstock rate to
     * compare against, unlike `sales` which is a genuine event log).
     * `changeGood`/highlighting decisions based on the CURRENT value are a
     * presentation concern — see ExecutiveSummaryPresenter.
     *
     * One grouped query serves both counts AND the DLC-proche percentage
     * the narrative needs, instead of three separate count() queries.
     *
     * @param  \Illuminate\Support\Collection<int, Product>  $produitsActifs
     * @return array{0: KpiExecutifResult, 1: KpiExecutifResult, 2: float}
     */
    private function tauxParStatut(int $companyId, $produitsActifs): array
    {
        $totalActifs = $produitsActifs->count();

        $comptesParStatut = StockClassification::where('company_id', $companyId)
            ->whereIn('product_id', $produitsActifs->pluck('id'))
            ->selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $enRupture = (int) ($comptesParStatut[StockClassificationStatus::RisqueRupture->value] ?? 0);
        $enSurstock = (int) ($comptesParStatut[StockClassificationStatus::Surstock->value] ?? 0);
        $enDlcProche = (int) ($comptesParStatut[StockClassificationStatus::DlcProche->value] ?? 0);

        $tauxRupture = $totalActifs > 0 ? ($enRupture / $totalActifs) * 100.0 : 0.0;
        $tauxSurstock = $totalActifs > 0 ? ($enSurstock / $totalActifs) * 100.0 : 0.0;
        $pourcentageDlcProche = $totalActifs > 0 ? ($enDlcProche / $totalActifs) * 100.0 : 0.0;

        $kpiRupture = new KpiExecutifResult(
            cle: 'taux_rupture',
            label: 'Taux de rupture',
            comparaison: ComparaisonPeriodeResult::comparer($tauxRupture, null),
        );

        $kpiSurstock = new KpiExecutifResult(
            cle: 'taux_surstock',
            label: 'Taux de surstock',
            comparaison: ComparaisonPeriodeResult::comparer($tauxSurstock, null),
        );

        return [$kpiRupture, $kpiSurstock, $pourcentageDlcProche];
    }

    /**
     * Rotation moyenne (batch, portfolio-relative ABC — reuses
     * RotationCalculator's batch method in ONE call per period) and
     * couverture moyenne (per-product SalesVelocityCalculator +
     * StockCoverageCalculator, looped in PHP only — see class docblock).
     *
     * Both KPIs get a genuine period-over-period comparison by recomputing
     * the SAME pure calculators against the PRIOR 30-day window's sales
     * data, reusing CURRENT total stock as the stock-level proxy for the
     * prior period too — the exact same accepted limitation already
     * documented for RotationCalculator's `stockMoyen` input in
     * App\Jobs\RecalculateStockClassification::donneesRotation() (the
     * schema keeps no historical daily stock snapshot to average over) and
     * the same "recompute retrospectively, no lookahead" technique already
     * used by App\Http\Controllers\ForecastController::buildDemandChartData().
     *
     * One grouped `sales` query (regardless of portfolio size) plus one
     * grouped `stock_items` query feed everything below — no N+1.
     *
     * @param  \Illuminate\Support\Collection<int, Product>  $produitsActifs
     * @return array{0: KpiExecutifResult, 1: KpiExecutifResult, 2: ?float} [rotation moyenne, couverture moyenne, couverture moyenne actuelle en jours]
     */
    private function rotationEtCouverture(
        int $companyId,
        $produitsActifs,
        CarbonImmutable $debutActuel,
        CarbonImmutable $finActuel,
        CarbonImmutable $debutPrecedent,
        CarbonImmutable $finPrecedent,
    ): array {
        if ($produitsActifs->isEmpty()) {
            $indisponible = new KpiExecutifResult('rotation_moyenne', 'Rotation moyenne', ComparaisonPeriodeResult::comparer(0.0, null));
            $indisponibleCouv = new KpiExecutifResult('couverture_moyenne', 'Couverture moyenne', ComparaisonPeriodeResult::comparer(0.0, null));

            return [$indisponible, $indisponibleCouv, null];
        }

        $productIds = $produitsActifs->pluck('id');

        // Wide enough to cover a 90-day velocity window ending EITHER at
        // today OR at the prior period's end (30 days ago) — see
        // FENETRE_VELOCITE_JOURS.
        $depuis = $debutPrecedent->subDays(self::FENETRE_VELOCITE_JOURS)->toDateString();

        $lignes = Sale::where('company_id', $companyId)
            ->whereIn('product_id', $productIds)
            ->where('date_vente', '>=', $depuis)
            ->select('product_id', 'date_vente', 'quantite', 'montant')
            ->get();

        $historiqueParProduit = [];
        $caActuelParProduit = [];
        $caPrecedentParProduit = [];

        $debutActuelStr = $debutActuel->toDateString();
        $finActuelStr = $finActuel->toDateString();
        $debutPrecedentStr = $debutPrecedent->toDateString();
        $finPrecedentStr = $finPrecedent->toDateString();

        foreach ($lignes as $ligne) {
            $pid = (string) $ligne->product_id;
            $dateStr = $ligne->date_vente->toDateString();

            $historiqueParProduit[$pid][] = [
                'date' => new DateTimeImmutable($dateStr),
                'quantite' => (float) $ligne->quantite,
            ];

            if ($dateStr >= $debutActuelStr && $dateStr <= $finActuelStr) {
                $caActuelParProduit[$pid] = ($caActuelParProduit[$pid] ?? 0.0) + (float) $ligne->montant;
            }

            if ($dateStr >= $debutPrecedentStr && $dateStr <= $finPrecedentStr) {
                $caPrecedentParProduit[$pid] = ($caPrecedentParProduit[$pid] ?? 0.0) + (float) $ligne->montant;
            }
        }

        $stockParProduit = StockItem::whereIn('product_id', $productIds)
            ->selectRaw('product_id, SUM(quantite_disponible) as total')
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        $rotationInputActuel = [];
        $rotationInputPrecedent = [];

        foreach ($produitsActifs as $produit) {
            $pid = (string) $produit->id;
            $stock = (float) ($stockParProduit[$produit->id] ?? 0.0);
            $cout = (float) $produit->prix_achat;

            $rotationInputActuel[$pid] = [
                'chiffreAffaires' => $caActuelParProduit[$pid] ?? 0.0,
                'stockMoyen' => $stock,
                'coutMoyenUnitaire' => $cout,
            ];
            $rotationInputPrecedent[$pid] = [
                'chiffreAffaires' => $caPrecedentParProduit[$pid] ?? 0.0,
                'stockMoyen' => $stock,
                'coutMoyenUnitaire' => $cout,
            ];
        }

        $rotationActuelle = $this->rotationCalculator->calculer($rotationInputActuel);
        $rotationPrecedente = $this->rotationCalculator->calculer($rotationInputPrecedent);

        $tauxRotationActuel = $this->moyenne(array_map(fn ($r) => $r->tauxRotation, $rotationActuelle));
        $tauxRotationPrecedent = $this->moyenne(array_map(fn ($r) => $r->tauxRotation, $rotationPrecedente));

        $couvertureActuelleValeurs = [];
        $couverturePrecedenteValeurs = [];

        foreach ($produitsActifs as $produit) {
            $pid = (string) $produit->id;
            $faits = $historiqueParProduit[$pid] ?? [];
            $stock = (float) ($stockParProduit[$produit->id] ?? 0.0);

            $vitesseActuelle = $this->velocityCalculator->calculer($faits, $finActuel);
            $couvActuelle = $this->coverageCalculator->calculer($stock, $vitesseActuelle);
            if ($couvActuelle->joursDeCouverture !== null) {
                $couvertureActuelleValeurs[] = $couvActuelle->joursDeCouverture;
            }

            // No-lookahead: only facts up to the prior period's end feed the
            // prior-period velocity, mirroring
            // ForecastController::buildDemandChartData()'s retrospective
            // technique.
            $faitsAvant = array_values(array_filter(
                $faits,
                static fn (array $f): bool => $f['date'] <= $finPrecedent,
            ));
            $vitessePrecedente = $this->velocityCalculator->calculer($faitsAvant, $finPrecedent);
            $couvPrecedente = $this->coverageCalculator->calculer($stock, $vitessePrecedente);
            if ($couvPrecedente->joursDeCouverture !== null) {
                $couverturePrecedenteValeurs[] = $couvPrecedente->joursDeCouverture;
            }
        }

        $couvertureActuelleMoyenne = $this->moyenne($couvertureActuelleValeurs);
        $couverturePrecedenteMoyenne = $this->moyenne($couverturePrecedenteValeurs);

        $kpiRotation = new KpiExecutifResult(
            cle: 'rotation_moyenne',
            label: 'Rotation moyenne',
            comparaison: ComparaisonPeriodeResult::comparer($tauxRotationActuel ?? 0.0, $tauxRotationPrecedent),
        );

        $kpiCouverture = new KpiExecutifResult(
            cle: 'couverture_moyenne',
            label: 'Couverture moyenne',
            comparaison: ComparaisonPeriodeResult::comparer($couvertureActuelleMoyenne ?? 0.0, $couverturePrecedenteMoyenne),
        );

        return [$kpiRotation, $kpiCouverture, $couvertureActuelleMoyenne];
    }

    /**
     * @param  array<int, ?float>  $valeurs
     */
    private function moyenne(array $valeurs): ?float
    {
        $valeurs = array_values(array_filter($valeurs, static fn (?float $v): bool => $v !== null));

        if ($valeurs === []) {
            return null;
        }

        return array_sum($valeurs) / count($valeurs);
    }

    /**
     * "Pertes DLC évitées" — closes the previously-documented gap (see
     * App\Services\Executive\Results\PertesDlcEviteesResult): `montant` is
     * now REAL, sourced from `dlc_loss_history`
     * (App\Models\DlcLossHistoryEntry, populated nightly by
     * App\Console\Commands\RecalculateDlcCommand /
     * App\Jobs\DetectDlcLosses), rather than the earlier hardcoded 0.0.
     *
     * Definition: for the calendar month(s) overlapping [$debut, $fin],
     * `sum(valeur_a_risque_detectee) - sum(valeur_reellement_perdue)` — what
     * DlcRiskAnalyzer flagged as at risk, minus what was actually lost
     * anyway. `dlc_loss_history` is monthly-granularity (fed by a nightly
     * sweep) while this service's own period convention is a 30-day rolling
     * window (see class docblock) — rather than force an exact day-for-day
     * match that the underlying data doesn't actually have, the rolling
     * window is mapped onto the calendar month(s) it overlaps, the same
     * kind of accepted granularity mismatch already documented elsewhere in
     * this service (e.g. `stockMoyen` reusing the CURRENT stock level as a
     * proxy for a prior period). A company with no `dlc_loss_history` rows
     * at all (e.g. no perishable products, or the nightly sweep hasn't run
     * yet) legitimately reports 0.0 for both periods — still fully honest,
     * just from "no data" rather than "not implemented" this time.
     *
     * The COUNT of DLC situations resolved before re-flagging remains real
     * and traceable via `alert_history`, kept alongside for transparency —
     * unchanged from the earlier version of this method.
     */
    private function pertesDlcEvitees(int $companyId, CarbonImmutable $debut, CarbonImmutable $fin): PertesDlcEviteesResult
    {
        // Counts BOTH the legacy agent_stock 'dlc_proche' resolutions (kept
        // for continuity with any pre-existing data — that generator no
        // longer emits new ones, see StockAlertGenerator's surgical change)
        // and the new agent_dlc 'dlc_risque' resolutions (DlcAlertGenerator
        // now owns DLC alerting going forward).
        $nombreResolues = AlertHistoryEntry::where('evenement', 'resolue_automatiquement')
            ->whereBetween('survenu_le', [$debut->startOfDay(), $fin->endOfDay()])
            ->whereHas('alert', function ($query) use ($companyId) {
                $query->where('company_id', $companyId)
                    ->where(function ($q) {
                        $q->where(function ($q2) {
                            $q2->where('agent_emetteur', 'agent_stock')
                                ->where('type', StockClassificationStatus::DlcProche->value);
                        })->orWhere(function ($q2) {
                            $q2->where('agent_emetteur', 'agent_dlc')
                                ->where('type', 'dlc_risque');
                        });
                    });
            })
            ->count();

        [$debutPrecedent, $finPrecedent] = $this->periodePrecedente($debut);

        $actuel = $this->pertesDlcEviteesMontant($companyId, $debut, $fin);
        $precedent = $this->pertesDlcEviteesMontant($companyId, $debutPrecedent, $finPrecedent);

        return new PertesDlcEviteesResult(
            montant: $actuel,
            nombreAlertesResolues: $nombreResolues,
            comparaison: ComparaisonPeriodeResult::comparer($actuel, $precedent),
        );
    }

    /**
     * `max(0.0, ...)`: if realized losses ever exceed the detected-at-risk
     * snapshot for the same month(s) — e.g. a lot expired before the nightly
     * risk sweep ever got a chance to flag it as at-risk — a negative
     * "avoided loss" figure would read as nonsensical to a dirigeant. It's
     * floored at 0.0 (meaning "no avoided loss to report this period")
     * rather than shown as a confusing negative number; the full, honest
     * raw figures remain queryable in `dlc_loss_history` for anyone who
     * needs the underlying detail.
     */
    private function pertesDlcEviteesMontant(int $companyId, CarbonImmutable $debut, CarbonImmutable $fin): float
    {
        $lignes = DlcLossHistoryEntry::where('company_id', $companyId)
            ->whereDate('mois', '>=', $debut->startOfMonth()->toDateString())
            ->whereDate('mois', '<=', $fin->startOfMonth()->toDateString())
            ->get(['valeur_a_risque_detectee', 'valeur_reellement_perdue']);

        $risque = (float) $lignes->sum(fn (DlcLossHistoryEntry $l) => (float) $l->valeur_a_risque_detectee);
        $perdu = (float) $lignes->sum(fn (DlcLossHistoryEntry $l) => (float) $l->valeur_reellement_perdue);

        return max(0.0, $risque - $perdu);
    }

    /**
     * Top N "Action requise" alerts: open, not currently deferred (a future
     * `reportee_jusqu_au`), ordered by échéance ascending (soonest first,
     * nulls last) then by estimated financial impact descending as the
     * tiebreaker.
     *
     * @return array<int, TopAlerteResult>
     */
    private function topAlertes(int $companyId): array
    {
        $alertes = Alert::where('company_id', $companyId)
            ->where('niveau', AlertLevel::ActionRequise)
            ->where('statut', AlertStatus::Ouverte)
            ->where(function ($query) {
                $query->whereNull('reportee_jusqu_au')
                    ->orWhereDate('reportee_jusqu_au', '<=', now()->toDateString());
            })
            ->with('alertable')
            ->get()
            ->map(fn (Alert $alert): TopAlerteResult => new TopAlerteResult(
                id: $alert->id,
                type: $alert->type,
                titre: $alert->titre,
                explication: $alert->explication,
                actionRecommandee: $alert->action_recommandee,
                echeance: $alert->echeance,
                impactFinancierEstime: $this->impactFinancier($alert),
            ))
            ->all();

        usort($alertes, function (TopAlerteResult $a, TopAlerteResult $b): int {
            if ($a->echeance === null && $b->echeance === null) {
                return $b->impactFinancierEstime <=> $a->impactFinancierEstime;
            }
            if ($a->echeance === null) {
                return 1;
            }
            if ($b->echeance === null) {
                return -1;
            }

            $comparaison = $a->echeance <=> $b->echeance;

            return $comparaison !== 0 ? $comparaison : ($b->impactFinancierEstime <=> $a->impactFinancierEstime);
        });

        return array_slice($alertes, 0, self::TOP_ALERTES_LIMITE);
    }

    /**
     * Extracts a monetary "impact financier estimé" from an alert's already
     * -persisted `derniere_donnees` snapshot (see
     * App\Services\Alerts\Generators\StockAlertGenerator and
     * App\Services\Alerts\Generators\ForecastAlertGenerator for exactly
     * what keys each agent puts there) rather than recomputing anything —
     * no cost figure traceable for a given alert type falls back to 0.0
     * (e.g. dlc_proche — see pertesDlcEvitees() — and sous_performance,
     * which never reaches this method anyway since it's never
     * ActionRequise).
     */
    private function impactFinancier(Alert $alert): float
    {
        $donnees = $alert->derniere_donnees ?? [];

        if (isset($donnees['coutEstime']) && $donnees['coutEstime'] !== null) {
            return (float) $donnees['coutEstime'];
        }

        $quantite = $donnees['quantiteRecommandee'] ?? $donnees['quantiteSuggeree'] ?? null;

        if ($quantite !== null && $alert->alertable instanceof Product) {
            return (float) $quantite * (float) $alert->alertable->prix_achat;
        }

        return 0.0;
    }

    /**
     * The first sentence of the most severe currently-open sous-performance
     * alert's own `explication`. Prompt 20 — `sous_performance_commerciale`
     * (App\Services\Alerts\Generators\SalesUnderperformanceAlertGenerator,
     * the three-reference objectif/historique/prévision detection) is
     * preferred over the older, simpler `sous_performance`
     * (historique-only, App\Services\Forecasting\UnderperformanceDetector)
     * whenever BOTH are open for a company: the richer alert is strictly
     * more informative (it already folds in the historique signal too when
     * that's part of why it fired — see SituationSousPerformance::Combinaison)
     * and carries a concrete recommended action, which the plain
     * `sous_performance` alert never does. Null when neither is open.
     */
    private function sousPerformanceTexte(int $companyId): ?string
    {
        $alerteCommerciale = Alert::where('company_id', $companyId)
            ->where('type', 'sous_performance_commerciale')
            ->where('statut', AlertStatus::Ouverte)
            ->get()
            ->sortByDesc(fn (Alert $a) => (float) ($a->derniere_donnees['impactEstimeDh'] ?? 0.0))
            ->first();

        if ($alerteCommerciale !== null) {
            return $this->premierePhrase($alerteCommerciale->explication);
        }

        $alerte = Alert::where('company_id', $companyId)
            ->where('type', 'sous_performance')
            ->where('statut', AlertStatus::Ouverte)
            ->get()
            ->sortByDesc(fn (Alert $a) => (float) ($a->derniere_donnees['baisseObserveePourcentage'] ?? 0.0))
            ->first();

        if ($alerte === null) {
            return null;
        }

        return $this->premierePhrase($alerte->explication);
    }

    /**
     * The first sentence of the most severe currently-open `geographie_zone`
     * alert's own `explication` (Prompt 21 — see
     * App\Services\Alerts\Generators\GeographieAlertGenerator). "Most
     * severe" = Action requise before Vigilance, then the larger
     * `partDuCaPourcentage` as the tiebreaker (a bigger zone's problem
     * matters more) — same "reuse the alert's own already-computed facts,
     * never recompute" posture as `sousPerformanceTexte()`. Null when no
     * such alert is open.
     */
    private function geographieTexte(int $companyId): ?string
    {
        $alerte = Alert::where('company_id', $companyId)
            ->where('type', 'geographie_zone')
            ->where('statut', AlertStatus::Ouverte)
            ->get()
            ->sortByDesc(fn (Alert $a) => (
                ($a->niveau === AlertLevel::ActionRequise ? 1000.0 : 0.0)
                + (float) ($a->derniere_donnees['partDuCaPourcentage'] ?? 0.0)
            ))
            ->first();

        if ($alerte === null) {
            return null;
        }

        return $this->premierePhrase($alerte->explication);
    }

    private function premierePhrase(string $texte): string
    {
        $position = strpos($texte, '. ');

        return $position !== false ? substr($texte, 0, $position + 1) : $texte;
    }
}
