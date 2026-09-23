<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\SupplierAlertGenerator;
use Illuminate\Console\Command;

/**
 * Nightly full-company sweep for Agent Approvisionnement's recurring-
 * lateness alert (App\Services\Alerts\Generators\SupplierAlertGenerator).
 * The per-reception trigger in
 * App\Services\Achats\PurchaseOrderReceptionService already catches the
 * common case (new lateness data just arrived for ONE supplier), but a
 * full, perimeter-free sweep is still needed so that a company-wide
 * CompanySettings threshold change (e.g. lowering N from 3 to 2) or a manual
 * data correction resolves/raises alerts without waiting for that
 * supplier's next delivery — same rationale as forecast:run's and
 * dlc:recalculer's own nightly full sweeps (see bootstrap/app.php).
 */
class RecalculateSupplierAlertsCommand extends Command
{
    protected $signature = 'fournisseurs:recalculer-alertes {--company= : Ne traiter que cette entreprise (ID)}';

    protected $description = 'Recalcule les alertes de retards récurrents fournisseurs (Agent Approvisionnement) pour toutes les entreprises.';

    public function __construct(private readonly AlertEngine $alertEngine)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $companyOption = $this->option('company');
        $companies = $companyOption !== null
            ? Company::where('id', (int) $companyOption)->get()
            : Company::whereNull('suspended_at')->get();

        foreach ($companies as $company) {
            $this->alertEngine->executer($company, new SupplierAlertGenerator);
        }

        $this->info(sprintf('Alertes fournisseurs recalculées pour %d entreprise(s).', $companies->count()));

        return self::SUCCESS;
    }
}
