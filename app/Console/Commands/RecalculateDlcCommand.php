<?php

namespace App\Console\Commands;

use App\Jobs\DetectDlcLosses;
use App\Jobs\RecalculateDlcRisk;
use App\Models\Company;
use App\Models\DlcLossHistoryEntry;
use App\Models\DlcRiskAssessment;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Nightly, full-company sweep for the DLC module — the natural home for two
 * things that need to happen on the passage of TIME rather than in response
 * to a user action (a stock movement, an import): a lot's `joursRestants`
 * shrinks every day even with zero data changes, and a DLC can silently
 * pass with nobody touching the record at all.
 *
 * Per company (limited to companies with at least one perishable product —
 * see App\Http\Middleware\HandleInertiaRequests' feature gate for the same
 * condition applied to the frontend nav):
 *
 *  1. Full-company App\Jobs\RecalculateDlcRisk recompute (refreshes every
 *     `dlc_risk_assessments` row and re-runs App\Services\Alerts\
 *     Generators\DlcAlertGenerator).
 *  2. Snapshots the CURRENT sum of `dlc_risk_assessments.valeur_a_risque`
 *     into this month's `dlc_loss_history.valeur_a_risque_detectee` — a
 *     REPLACE (`updateOrCreate`), not an increment: see
 *     `dlc_loss_history`'s migration docblock for why accumulating this
 *     figure across multiple nightly runs within the same month would
 *     double/triple-count the same still-at-risk lot every night. Re-run
 *     safe by construction.
 *  3. App\Jobs\DetectDlcLosses: finds lots whose DLC has now passed with
 *     stock still on hand and accumulates their value into this month's
 *     `valeur_reellement_perdue` (its own, separate, per-stock_item dedup —
 *     see that job's docblock).
 *
 * Both jobs are dispatched SYNCHRONOUSLY (`dispatchSync`): this command
 * already runs off-hours via the scheduler (see bootstrap/app.php), so there
 * is no user-facing latency to protect, and running synchronously lets step
 * 2 read a truly just-refreshed `dlc_risk_assessments` snapshot without a
 * race against an async queue worker.
 */
class RecalculateDlcCommand extends Command
{
    protected $signature = 'dlc:recalculer {--company= : Ne traiter que cette entreprise (ID)}';

    protected $description = "Recalcule le risque DLC par lot, l'historique des pertes DLC et les alertes associées.";

    public function handle(): int
    {
        $companyOption = $this->option('company');

        $companiesQuery = $companyOption !== null
            ? Company::where('id', (int) $companyOption)
            : Company::whereNull('suspended_at');

        // Feature gate: only companies with at least one perishable product
        // have anything for this module to compute — same cheap check as
        // App\Http\Middleware\HandleInertiaRequests's frontend nav gate.
        $companies = $companiesQuery
            ->get()
            ->filter(fn (Company $c): bool => Product::where('company_id', $c->id)->where('perissable', true)->exists())
            ->values();

        if ($companies->isEmpty()) {
            $this->info('Aucune entreprise avec des produits périssables.');

            return self::SUCCESS;
        }

        $moisCourant = CarbonImmutable::now()->startOfMonth()->toDateString();

        foreach ($companies as $company) {
            RecalculateDlcRisk::dispatchSync($company->id);

            $valeurARisque = (float) DlcRiskAssessment::where('company_id', $company->id)->sum('valeur_a_risque');

            // Manual find-then-update/create, NOT updateOrCreate(): its
            // search array does a plain where('mois', $moisCourant), but
            // Eloquent's `date` cast persists a full "Y-m-d H:i:s" value —
            // see App\Jobs\DetectDlcLosses's docblock for the same
            // documented pitfall (and App\Services\Import\ImportWriter::
            // firstOrNewByDate() for the original precedent in this
            // codebase).
            $ligne = DlcLossHistoryEntry::where('company_id', $company->id)
                ->whereDate('mois', $moisCourant)
                ->first();

            if ($ligne === null) {
                DlcLossHistoryEntry::create([
                    'company_id' => $company->id,
                    'mois' => $moisCourant,
                    'valeur_a_risque_detectee' => $valeurARisque,
                ]);
            } else {
                $ligne->update(['valeur_a_risque_detectee' => $valeurARisque]);
            }

            DetectDlcLosses::dispatchSync($company->id);
        }

        $this->info(sprintf('DLC : %d entreprise(s) traitée(s).', $companies->count()));

        return self::SUCCESS;
    }
}
