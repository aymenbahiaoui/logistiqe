<?php

namespace App\Console\Commands;

use App\Enums\ForecastSnapshotOrigin;
use App\Models\Company;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Forecasting\DemandForecaster;
use App\Services\Forecasting\EcartAnalyzer;
use App\Services\Forecasting\Support\SalesHistoryFetcher;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * One-off (or re-runnable) amortization command: replays DemandForecaster on
 * WEEKLY past cutoff dates over the last `--mois` months, using — via
 * App\Services\Forecasting\Support\SalesHistoryFetcher — ONLY sales that
 * existed strictly before each cutoff, and writes the resulting
 * App\Models\ForecastSnapshot rows already evaluated against what actually
 * sold afterward. Without this, `forecast_snapshots` stays empty (and
 * EcartAnalyzer::fiabilite() has nothing to measure) for a full horizon
 * after this feature first ships, since real snapshots only accumulate one
 * nightly `forecast:run` at a time.
 *
 * Weekly, not daily, cutoffs: adjacent-day forecasts over a 30/60/90-day
 * horizon overlap almost entirely, so daily cutoffs would multiply the
 * snapshot count ~7x for negligible additional signal — no requirement in
 * the spec pins the granularity, and weekly mirrors the cadence
 * ForecastController::buildDemandChartData() already uses for its own
 * retrospective, no-lookahead mini-backtest.
 *
 * A (cutoff, horizon) pair is only written when its resulting `periode_fin`
 * has ALREADY passed (there must be real Sale rows to evaluate against
 * immediately — see class docblock on ForecastSnapshot: a backtest row is
 * always pre-evaluated, never left pending for forecast:evaluer-ecarts).
 * Pairs whose period hasn't completed yet are silently skipped, not written
 * unevaluated — that's forecast:run's job going forward, not backtest's.
 *
 * Never overwrites a genuine ('reel') snapshot that already occupies the
 * same natural key (company, product, periode_debut, horizon_jours) — only
 * ever fills a gap or updates its own prior ('backtest') rows, so re-running
 * this command is safe even once the feature has been live for a while and
 * real snapshots have started to accumulate in the same date range.
 */
class BacktestForecastCommand extends Command
{
    protected $signature = 'forecast:backtest {--mois=6 : Profondeur historique à rejouer, en mois} {--company= : Ne traiter que cette entreprise (ID)}';

    protected $description = 'Rejoue les prévisions sur des dates de coupe passées et enregistre des instantanés déjà évalués (amorçage de l\'historique).';

    private const HORIZONS = [30, 60, 90];

    public function __construct(
        private readonly DemandForecaster $forecaster,
        private readonly SalesHistoryFetcher $historyFetcher,
        private readonly EcartAnalyzer $ecartAnalyzer,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $aujourdhui = CarbonImmutable::now()->startOfDay();
        $mois = max(1, (int) $this->option('mois'));

        $companyOption = $this->option('company');
        $companies = $companyOption !== null
            ? Company::where('id', (int) $companyOption)->get()
            : Company::all();

        if ($companies->isEmpty()) {
            $this->warn('Aucune entreprise correspondante.');

            return self::SUCCESS;
        }

        $totalEcrits = 0;
        $totalIgnores = 0;

        foreach ($companies as $company) {
            [$ecrits, $ignores] = $this->traiterEntreprise($company, $aujourdhui, $mois);
            $totalEcrits += $ecrits;
            $totalIgnores += $ignores;
        }

        $this->info(sprintf(
            'Backtest terminé : %d entreprise(s), %d instantané(s) écrit(s), %d ignoré(s) (déjà réel ou période non terminée).',
            $companies->count(),
            $totalEcrits,
            $totalIgnores,
        ));

        return self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: int} [écrits, ignorés]
     */
    private function traiterEntreprise(Company $company, CarbonImmutable $aujourdhui, int $mois): array
    {
        $produits = Product::where('company_id', $company->id)->where('actif', true)->get();
        $debutFenetre = $aujourdhui->copy()->subMonths($mois)->startOfDay();

        $ecrits = 0;
        $ignores = 0;

        foreach ($produits as $produit) {
            for ($coupure = $debutFenetre->copy(); $coupure->lt($aujourdhui); $coupure = $coupure->addWeek()) {
                foreach (self::HORIZONS as $horizon) {
                    $periodeFin = $coupure->copy()->addDays($horizon);

                    if ($periodeFin->gt($aujourdhui)) {
                        // Period hasn't completed yet: nothing to evaluate
                        // against — forecast:run/forecast:evaluer-ecarts will
                        // cover this ground for real once it actually has.
                        $ignores++;

                        continue;
                    }

                    if ($this->ecrireInstantane($company, $produit, $coupure, $horizon, $periodeFin)) {
                        $ecrits++;
                    } else {
                        $ignores++;
                    }
                }
            }
        }

        return [$ecrits, $ignores];
    }

    private function ecrireInstantane(
        Company $company,
        Product $produit,
        CarbonImmutable $coupure,
        int $horizon,
        CarbonImmutable $periodeFin,
    ): bool {
        $existant = ForecastSnapshot::where('company_id', $company->id)
            ->where('product_id', $produit->id)
            ->whereDate('periode_debut', $coupure->toDateString())
            ->where('horizon_jours', $horizon)
            ->first();

        // Never clobber a genuinely-emitted forecast:run snapshot.
        if ($existant !== null && $existant->origine === ForecastSnapshotOrigin::Reel) {
            return false;
        }

        $historique = $this->historyFetcher->pour($company, $produit->id, $coupure);
        $prevision = $this->forecaster->prevoir($historique, $horizon, $coupure);

        $realise = (float) Sale::where('company_id', $company->id)
            ->where('product_id', $produit->id)
            ->whereDate('date_vente', '>=', $coupure->toDateString())
            ->whereDate('date_vente', '<=', $periodeFin->toDateString())
            ->sum('quantite');

        $ecart = $this->ecartAnalyzer->analyser($realise, $prevision->valeur, null);

        // Reuses the row already fetched above ($existant, either null or a
        // prior 'backtest' row this command is re-running over) rather than
        // a second updateOrCreate() lookup — see ForecastSnapshot::
        // firstOrNewParCleNaturelle()'s docblock for why a plain
        // updateOrCreate() search never matches a date-cast column anyway.
        $snapshot = $existant ?? new ForecastSnapshot([
            'company_id' => $company->id,
            'product_id' => $produit->id,
            'periode_debut' => $coupure->toDateString(),
            'horizon_jours' => $horizon,
        ]);

        $snapshot->fill([
            'genere_le' => $coupure,
            'periode_fin' => $periodeFin->toDateString(),
            'quantite_prevue' => $prevision->valeur,
            'methode' => $prevision->methode,
            'confiance' => $prevision->confiance->value,
            'origine' => ForecastSnapshotOrigin::Backtest->value,
            'quantite_reelle' => $realise,
            'ecart_pourcentage' => $ecart->ecartVsPrevisionPourcentage,
            'evalue_le' => CarbonImmutable::now(),
        ])->save();

        return true;
    }
}
