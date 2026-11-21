<?php

namespace App\Services\Forecasting;

use App\Models\Product;
use App\Models\Sale;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Services\Logistics\Support\DailySalesSeries;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

/**
 * Builds the "Évolution de la demande et des ventes" chart series
 * (resources/js/components/logistics-dashboard/DemandChart.jsx).
 *
 * Extracted verbatim from App\Http\Controllers\ForecastController, which
 * held it as a private method, so that BOTH screens rendering that chart
 * can feed it real data: the "Prévisions IA" page (/forecast) and the
 * executive dashboard (/dashboard). CLAUDE.md requires business logic to
 * live in app/Services rather than a controller anyway; the dashboard
 * needing the same series is what finally forced the move.
 *
 * Both callers defer it (Inertia::defer) — see construire()'s docblock for
 * why this is the heaviest block on either page.
 */
class DemandChartSeriesBuilder
{
    /**
     * Number of completed weeks plotted. Also drives
     * indexActifParDefaut(), so the two can never drift apart.
     */
    public const SEMAINES = 8;

    public function __construct(private readonly DemandForecaster $forecaster) {}

    /**
     * Builds the last SEMAINES completed weeks of realized sales quantity
     * ("ventesReelles") alongside a RETROSPECTIVE, no-lookahead demand
     * forecast for that same week ("previsionsIA"): for each past week,
     * DemandForecaster is run using only sales history strictly before that
     * week started, so the "prevision" line is what the model would
     * genuinely have predicted at the time, not hindsight.
     *
     * This is the one place a Forecasting service is invoked live from a
     * read path rather than read back from `forecasts` — a deliberate
     * choice: `forecasts` only ever holds the CURRENT (forward-looking)
     * belief per target+horizon (see Forecast model docblock), not a log of
     * past per-week predictions, so there is nothing to read back for a
     * retrospective chart. Recomputing 8 small forecasts on a page load is
     * cheap; this is exactly the kind of "heavier" work Inertia::defer()
     * exists for.
     *
     * @return array<int, array{date: string, ventesReelles: float, previsionsIA: float}>
     */
    public function construire(int $companyId): array
    {
        $today = CarbonImmutable::now()->startOfDay();

        $productIds = Product::where('company_id', $companyId)->where('actif', true)->pluck('id');

        if ($productIds->isEmpty()) {
            return [];
        }

        $depuis = $today->subDays((self::SEMAINES + 1) * 7)->toDateString();

        $historique = Sale::where('company_id', $companyId)
            ->whereIn('product_id', $productIds)
            ->where('date_vente', '>=', $depuis)
            ->select('date_vente', 'quantite')
            ->get()
            ->map(static fn (Sale $vente): array => [
                'date' => new DateTimeImmutable($vente->date_vente->format('Y-m-d')),
                'quantite' => (float) $vente->quantite,
            ])
            ->all();

        $serieComplete = new DailySalesSeries($historique, $today);

        $points = [];

        for ($i = self::SEMAINES - 1; $i >= 0; $i--) {
            $finSemaine = $today->subWeeks($i);
            $debutSemaine = $finSemaine->subDays(6);

            $reel = 0.0;
            for ($jour = $debutSemaine; $jour <= $finSemaine; $jour = $jour->addDay()) {
                $reel += $serieComplete->quantitePour($jour);
            }

            $historiqueAvant = array_values(array_filter(
                $historique,
                static fn (array $fait): bool => $fait['date'] < $debutSemaine,
            ));
            $prevision = $this->forecaster->prevoir($historiqueAvant, 7, $debutSemaine->subDay())->valeur;

            $points[] = [
                'date' => FrenchDateFormatter::jourMois($finSemaine),
                'ventesReelles' => round($reel, 1),
                'previsionsIA' => round($prevision, 1),
            ];
        }

        return $points;
    }

    /**
     * Index of the point the chart opens its tooltip on: the third week from
     * the end, i.e. a recent-but-not-last point, so the opened tooltip never
     * overflows the right edge of the plot area.
     */
    public function indexActifParDefaut(): int
    {
        return max(0, self::SEMAINES - 3);
    }
}
