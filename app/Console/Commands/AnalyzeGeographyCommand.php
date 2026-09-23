<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\GeographieAlertGenerator;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Geographie\GeographieAnalysisService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Nightly, full-company sweep for business plan §11's geographic analysis —
 * runs at 03:30, last in the nightly chain (see bootstrap/app.php), after
 * `ventes:analyser-sous-performance` (03:25).
 *
 * Reuses App\Services\Geographie\GeographieAnalysisService::analyser() —
 * the SAME entry point App\Http\Controllers\AnalyticsController calls for
 * the page — so the alert this command generates and the numbers shown on
 * /analyses can never drift apart from each other.
 */
class AnalyzeGeographyCommand extends Command
{
    protected $signature = 'geographie:analyser {--company= : Ne traiter que cette entreprise (ID)}';

    protected $description = 'Analyse la répartition géographique des ventes et génère les alertes correspondantes.';

    public function __construct(
        private readonly GeographieAnalysisService $analysisService,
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

        $totalZones = 0;

        foreach ($companies as $company) {
            $analyse = $this->analysisService->analyser($company->id, $dateReference);
            $totalZones += count($analyse->zones);

            $generateur = new GeographieAlertGenerator($analyse, $dateReference->toDateTimeImmutable());
            $this->alertEngine->executer($company, $generateur);

            // So App\Services\Executive\ExecutiveSummaryService's own cached
            // bundle picks up a freshly created/resolved geographie_zone
            // alert (its narrative reads that alert — see
            // ExecutiveSummaryService::geographieTexte()), same reasoning as
            // every other nightly command bumping this same shared counter.
            $this->cacheVersion->invalider($company->id);
        }

        $this->info(sprintf(
            '%d entreprise(s) traitée(s), %d zone(s) analysée(s).',
            $companies->count(),
            $totalZones,
        ));

        return self::SUCCESS;
    }
}
