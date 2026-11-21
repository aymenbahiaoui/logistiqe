<?php

namespace App\Http\Controllers;

use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Forecast;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Services\Forecasting\DemandChartSeriesBuilder;
use App\Services\Forecasting\EcartAnalyzer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the "Prévisions IA" screen (resources/js/Pages/Forecast.jsx,
 * moved from the pre-built logistics-dashboard mock — see
 * docs/frontend-inventory.md section 2.5). All the actual forecasting math
 * lives in App\Services\Forecasting / App\Services\Logistics and runs
 * nightly via `forecast:run` (App\Console\Commands\RunForecastCommand);
 * this controller only reads back what that command already computed and
 * persisted (Forecast rows, Alert rows) — it does not re-run the
 * calculators for the KPI tiles or the risk list, keeping this a thin,
 * read-only presenter as required by CLAUDE.md. The single exception is
 * the historical+forecast chart series, which is retrospective/backtested
 * and cheap enough to compute on read, and is deferred (Inertia::defer)
 * precisely because it's the heaviest part of this page; it now lives in
 * App\Services\Forecasting\DemandChartSeriesBuilder because the executive
 * dashboard (App\Http\Controllers\DashboardController) renders the same
 * chart and needs the same series.
 */
class ForecastController extends Controller
{
    public function __construct(
        private readonly DemandChartSeriesBuilder $demandChartSeriesBuilder,
    ) {}

    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        return Inertia::render('Forecast', [
            'forecastPageStats' => $this->buildStats($companyId),
            'stockoutRisks' => $this->buildStockoutRisks($companyId),
            'demandChartData' => Inertia::defer(fn () => $this->demandChartSeriesBuilder->construire($companyId)),
            'defaultActiveChartIndex' => $this->demandChartSeriesBuilder->indexActifParDefaut(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildStats(int $companyId): array
    {
        $previsions = Forecast::where('company_id', $companyId)->count();

        $ruptures = Alert::where('company_id', $companyId)
            ->where('type', 'risque_rupture')
            ->where('statut', AlertStatus::Ouverte)
            ->count();

        $declins = Alert::where('company_id', $companyId)
            ->where('type', 'sous_performance')
            ->where('statut', AlertStatus::Ouverte)
            ->count();

        $confianceDominante = Forecast::where('company_id', $companyId)
            ->pluck('confiance')
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first();

        return [
            [
                'key' => 'previsions',
                'label' => 'Prévisions actives',
                'value' => (string) $previsions,
                // No historical KPI-delta is tracked between two forecast:run
                // executions in the current data model (forecasts only ever
                // holds the latest belief — see Forecast model), so these
                // KpiCard "change" figures are neutral placeholders rather
                // than a fabricated trend.
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'Produits, gammes et marques actifs, tous horizons confondus.',
                'icon' => 'Boxes',
                'color' => 'blue',
            ],
            [
                'key' => 'ruptures',
                'label' => 'Risques de rupture',
                'value' => (string) $ruptures,
                'change' => '—',
                'changeDirection' => $ruptures > 0 ? 'up' : 'down',
                'changeGood' => $ruptures === 0,
                'note' => 'Alertes ouvertes, échéance sous 90 jours.',
                'icon' => 'AlertTriangle',
                'color' => 'amber',
                'highlight' => $ruptures > 0,
            ],
            [
                'key' => 'declins',
                'label' => 'Sous-performances détectées',
                'value' => (string) $declins,
                'change' => '—',
                'changeDirection' => $declins > 0 ? 'up' : 'down',
                'changeGood' => $declins === 0,
                'note' => 'Produits, gammes ou marques en déclin durable.',
                'icon' => 'FileClock',
                'color' => 'violet',
            ],
            [
                'key' => 'confiance',
                'label' => 'Confiance moyenne',
                'value' => $confianceDominante !== null ? ucfirst((string) $confianceDominante) : 'N/A',
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'Niveau de confiance dominant des prévisions actives.',
                'icon' => 'RefreshCcw',
                'color' => 'cyan',
            ],
            $this->buildFiabiliteCard($companyId),
        ];
    }

    /**
     * Aggregate reliability of the forecasting engine (MAPE/biais), from
     * every evaluated App\Models\ForecastSnapshot for this company over the
     * last 6 calendar months — see App\Services\Forecasting\
     * EcartAnalyzer::fiabilite(). Added as a 5th entry to the existing,
     * data-driven `forecastPageStats` list rather than a new UI block: the
     * KPI grid already maps over this array with no fixed count, so this
     * needs no JSX/design change (Prompt 19 §6). Per-product écart detail
     * stays out of this page; it surfaces via the existing `ecart_prevision`
     * alerts in the Journal d'alertes (AlertsJournal.jsx) instead.
     *
     * @return array<string, mixed>
     */
    private function buildFiabiliteCard(int $companyId): array
    {
        $ecarts = ForecastSnapshot::where('company_id', $companyId)
            ->whereNotNull('ecart_pourcentage')
            ->where('evalue_le', '>=', now()->subMonths(6))
            ->pluck('ecart_pourcentage')
            ->map(static fn ($v): float => (float) $v)
            ->all();

        $fiabilite = app(EcartAnalyzer::class)->fiabilite($ecarts);

        return [
            'key' => 'fiabilite',
            'label' => 'Fiabilité du moteur (MAPE)',
            'value' => $fiabilite->mape !== null ? number_format($fiabilite->mape, 0).'%' : 'N/A',
            'change' => '—',
            'changeDirection' => 'up',
            'changeGood' => $fiabilite->mape === null || $fiabilite->mape <= 20.0,
            'note' => $fiabilite->explication,
            'icon' => 'ClipboardList',
            'color' => 'emerald',
        ];
    }

    /**
     * @return array<int, array{sku: string, product: string, daysLeft: int, recommendedQty: int}>
     */
    private function buildStockoutRisks(int $companyId): array
    {
        return Alert::where('company_id', $companyId)
            ->where('type', 'risque_rupture')
            ->where('statut', AlertStatus::Ouverte)
            ->whereNotNull('alertable_id')
            ->with('alertable')
            ->orderBy('echeance')
            ->limit(6)
            ->get()
            ->filter(fn (Alert $alert): bool => $alert->alertable instanceof Product)
            ->map(function (Alert $alert): array {
                /** @var Product $product */
                $product = $alert->alertable;

                return [
                    'sku' => $product->reference,
                    'product' => $product->designation,
                    'daysLeft' => $alert->echeance !== null
                        ? (int) now()->startOfDay()->diffInDays($alert->echeance)
                        : 0,
                    'recommendedQty' => $this->extraireQuantiteRecommandee($alert->action_recommandee),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * action_recommandee is a French sentence this same feature writes (see
     * App\Services\Alerts\Generators\ForecastAlertGenerator::candidatRisqueRupture):
     * "Commander 1 500 unités." The `alerts` table (an already-fixed
     * migration from an earlier prompt) has no dedicated numeric column for
     * this quantity, so rather than adding one outside this feature's
     * scope, the number is parsed back out of a sentence format this same
     * code fully controls and is free to keep in sync.
     */
    private function extraireQuantiteRecommandee(?string $actionRecommandee): int
    {
        if ($actionRecommandee === null) {
            return 0;
        }

        if (preg_match('/Commander\s+([\d\s]+)\s+unit/u', $actionRecommandee, $matches) !== 1) {
            return 0;
        }

        return (int) str_replace(' ', '', trim($matches[1]));
    }
}
