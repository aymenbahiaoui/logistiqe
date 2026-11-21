<?php

namespace App\Http\Controllers;

use App\Services\Executive\ExecutiveSummaryPresenter;
use App\Services\Executive\ExecutiveSummaryService;
use App\Services\Forecasting\DemandChartSeriesBuilder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the authenticated dashboard ("/dashboard" ->
 * resources/js/Pages/Dashboard.jsx -> LogisticsDashboard.jsx; the former
 * mock supervisor branch was removed — that back-office lives in the
 * separate admin project).
 *
 * Agent Exécutif (App\Services\Executive\ExecutiveSummaryService) computes
 * the KPI/comparison/top-alerts/narrative blocks that replace
 * LogisticsDashboard's hardcoded mock arrays (`kpis`, `revenueKpi`,
 * `alertsFeed`) plus its page-header narrative subtitle — see that
 * service's docblock for the period convention, caching, and the documented
 * KPI/design-freeze trade-off. Per the mission spec: the CA card is cheap
 * (one aggregate query pair) and stays eager; the heavier blocks (rupture/
 * surstock/rotation/couverture aggregates, top alertes, narrative) are
 * deferred via Inertia::defer(), the same pattern already established by
 * App\Http\Controllers\ForecastController for this codebase's other
 * "costlier" block (its demand chart). All four deferred props share the
 * default defer group, so the frontend resolves them together in a single
 * follow-up request; ExecutiveSummaryService::resumer() is cached, so only
 * the first of the (up to three) calls within that request actually
 * recomputes anything.
 *
 * The fourth deferred prop is demandChartData: the "Évolution de la demande
 * et des ventes" chart used to render the frontend mock fixture
 * (resources/js/data/dashboardData.js), which is the default DemandChart.jsx
 * falls back to when the page passes it nothing — as this one did. It now
 * gets the same real, retrospective series the "Prévisions
 * IA" page shows, via App\Services\Forecasting\DemandChartSeriesBuilder —
 * the service that method was extracted into so both screens can share it.
 * defaultActiveChartIndex is a constant-derived integer, so it stays eager.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly ExecutiveSummaryService $executiveSummaryService,
        private readonly ExecutiveSummaryPresenter $presenter,
        private readonly DemandChartSeriesBuilder $demandChartSeriesBuilder,
    ) {}

    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        $chiffreAffaires = $this->executiveSummaryService->chiffreAffairesPeriode($companyId);
        $sparkline = $this->executiveSummaryService->sparklineCaRecente($companyId);

        return Inertia::render('Dashboard', [
            'revenueKpi' => $this->presenter->revenueKpi($chiffreAffaires, $sparkline),
            'kpis' => Inertia::defer(fn () => $this->presenter->kpiCards($this->executiveSummaryService->resumer($companyId)->kpis)),
            'alertsFeed' => Inertia::defer(fn () => $this->presenter->alertsFeed($this->executiveSummaryService->resumer($companyId)->topAlertes)),
            'narrative' => Inertia::defer(fn () => $this->executiveSummaryService->resumer($companyId)->narrative),
            'demandChartData' => Inertia::defer(fn () => $this->demandChartSeriesBuilder->construire($companyId)),
            'defaultActiveChartIndex' => $this->demandChartSeriesBuilder->indexActifParDefaut(),
        ]);
    }
}
