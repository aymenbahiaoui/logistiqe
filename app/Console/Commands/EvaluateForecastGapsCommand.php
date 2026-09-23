<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\ForecastSnapshot;
use App\Models\Sale;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\ForecastGapAlertGenerator;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Forecasting\EcartAnalyzer;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Nightly, full-company sweep that closes the loop App\Console\Commands\
 * RunForecastCommand opens by writing App\Models\ForecastSnapshot rows: for
 * every snapshot whose `periode_fin` has now passed and that has never been
 * evaluated, sums the product's realized Sale quantity over
 * [periode_debut, periode_fin], writes `quantite_reelle` / `ecart_pourcentage`
 * / `evalue_le` (once, forever — a snapshot is never re-evaluated), and lets
 * App\Services\Alerts\Generators\ForecastGapAlertGenerator surface an
 * `ecart_prevision` alert for whichever of THIS run's evaluated snapshots
 * clear the company's `seuil_ecart_prevision_pourcentage`.
 *
 * Runs at 03:05, between `forecast:run` (03:00, which writes today's fresh
 * snapshots) and `dlc:recalculer` (03:15) — see bootstrap/app.php.
 *
 * Idempotent by construction: the `whereNull('evalue_le')` scan can never
 * pick the same snapshot twice, so rerunning this command the same day is a
 * no-op for every snapshot it already evaluated.
 */
class EvaluateForecastGapsCommand extends Command
{
    protected $signature = 'forecast:evaluer-ecarts {--company= : Ne traiter que cette entreprise (ID)}';

    protected $description = 'Évalue les instantanés de prévision dont la période est terminée et génère les alertes d\'écart correspondantes.';

    public function __construct(
        private readonly EcartAnalyzer $ecartAnalyzer,
        private readonly AlertEngine $alertEngine,
        private readonly ExecutiveSummaryCacheVersion $cacheVersion,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $aujourdhui = CarbonImmutable::now()->startOfDay();

        $companyOption = $this->option('company');
        $companies = $companyOption !== null
            ? Company::where('id', (int) $companyOption)->get()
            : Company::whereNull('suspended_at')->get();

        if ($companies->isEmpty()) {
            $this->warn('Aucune entreprise correspondante.');

            return self::SUCCESS;
        }

        $totalEvalues = 0;
        $totalAlertes = 0;

        foreach ($companies as $company) {
            [$evalues, $alertes] = $this->traiterEntreprise($company, $aujourdhui);
            $totalEvalues += $evalues;
            $totalAlertes += $alertes;
        }

        $this->info(sprintf(
            'Évaluation des écarts terminée : %d entreprise(s), %d instantané(s) évalué(s), %d alerte(s) émise(s)/mise(s) à jour.',
            $companies->count(),
            $totalEvalues,
            $totalAlertes,
        ));

        return self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: int} [instantanés évalués, alertes traitées]
     */
    private function traiterEntreprise(Company $company, CarbonImmutable $aujourdhui): array
    {
        $snapshotsDus = ForecastSnapshot::where('company_id', $company->id)
            ->whereNull('evalue_le')
            ->whereDate('periode_fin', '<', $aujourdhui->toDateString())
            ->get();

        if ($snapshotsDus->isEmpty()) {
            return [0, 0];
        }

        foreach ($snapshotsDus as $snapshot) {
            $this->evaluerSnapshot($snapshot);
        }

        $seuil = CompanySettings::forCompany($company->id)->seuil_ecart_prevision_pourcentage
            ?? CompanySettings::DEFAUT_SEUIL_ECART_PREVISION_POURCENTAGE;

        $perimetre = $snapshotsDus->pluck('id')->all();
        $generateur = new ForecastGapAlertGenerator($seuil);
        $this->alertEngine->executer($company, $generateur, $perimetre);

        // Fresh écart alerts feed the Agent Exécutif narrative/KPI bundle
        // just like every other nightly recompute — see
        // ExecutiveSummaryCacheVersion's docblock.
        $this->cacheVersion->invalider($company->id);

        return [$snapshotsDus->count(), count($perimetre)];
    }

    private function evaluerSnapshot(ForecastSnapshot $snapshot): void
    {
        $realise = (float) Sale::where('company_id', $snapshot->company_id)
            ->where('product_id', $snapshot->product_id)
            ->whereDate('date_vente', '>=', $snapshot->periode_debut->toDateString())
            ->whereDate('date_vente', '<=', $snapshot->periode_fin->toDateString())
            ->sum('quantite');

        $prevu = (float) $snapshot->quantite_prevue;
        $resultat = $this->ecartAnalyzer->analyser($realise, $prevu, null);

        $snapshot->update([
            'quantite_reelle' => $realise,
            'ecart_pourcentage' => $resultat->ecartVsPrevisionPourcentage,
            'evalue_le' => CarbonImmutable::now(),
        ]);
    }
}
