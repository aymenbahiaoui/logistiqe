<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\RoiGain;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use App\Services\Roi\ClientsRecuperesCalculator;
use App\Services\Roi\Contracts\GainCalculator;
use App\Services\Roi\EconomieAchatCalculator;
use App\Services\Roi\EconomieStockCalculator;
use App\Services\Roi\PertesEviteesCalculator;
use App\Services\Roi\VentesRecupereesCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Nightly, full-company sweep for business plan §15's ROI feature — runs at
 * 03:40, last in the nightly chain (see bootstrap/app.php). `--date` lets
 * the demo seeder replay past months to build a genuine, non-fabricated
 * monthly history (see database\seeders\DemoMoroccanSeeder).
 *
 * Idempotent by construction: App\Models\RoiGain's unique constraint on
 * (company_id, type, source_type, source_id) means a replayed calculation
 * updates the existing row in place rather than duplicating it.
 *
 * Attribution guard: no gain is EVER registered for a period before the
 * company's own `activated_at` — the imported historical data before that
 * date is the "before the platform" reference period the calculators
 * compare against, not something the platform can claim credit for.
 */
class CalculateRoiCommand extends Command
{
    protected $signature = 'roi:calculer {--company= : Ne traiter que cette entreprise (ID)} '
        .'{--date= : Date de référence (Y-m-d), pour rejouer un mois passé}';

    protected $description = 'Calcule les gains de ROI attribuables à la plateforme et met à jour le registre.';

    public function __construct(
        private readonly VentesRecupereesCalculator $ventesRecuperees,
        private readonly PertesEviteesCalculator $pertesEvitees,
        private readonly ClientsRecuperesCalculator $clientsRecuperes,
        private readonly EconomieStockCalculator $economieStock,
        private readonly EconomieAchatCalculator $economieAchat,
        private readonly ExecutiveSummaryCacheVersion $cacheVersion,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $dateOption = $this->option('date');
        $dateReference = $dateOption !== null
            ? CarbonImmutable::parse($dateOption)->endOfDay()
            : CarbonImmutable::now();

        $companyOption = $this->option('company');
        $companies = $companyOption !== null
            ? Company::where('id', (int) $companyOption)->get()
            : Company::whereNull('suspended_at')->get();

        if ($companies->isEmpty()) {
            $this->warn('Aucune entreprise correspondante.');

            return self::SUCCESS;
        }

        /** @var list<GainCalculator> $calculateurs */
        $calculateurs = [
            $this->ventesRecuperees,
            $this->pertesEvitees,
            $this->clientsRecuperes,
            $this->economieStock,
            $this->economieAchat,
        ];

        $totalGains = 0;

        foreach ($companies as $company) {
            $activation = $company->activated_at !== null
                ? CarbonImmutable::parse($company->activated_at)->startOfMonth()
                : null;

            foreach ($calculateurs as $calculateur) {
                foreach ($calculateur->calculer($company->id, $dateReference) as $gain) {
                    // Aucun gain avant l'activation — voir class docblock.
                    if ($activation === null || $gain->periode->lt($activation)) {
                        continue;
                    }

                    RoiGain::updateOrCreate(
                        [
                            'company_id' => $company->id,
                            'type' => $gain->type,
                            'source_type' => $gain->sourceType,
                            'source_id' => $gain->sourceId,
                        ],
                        [
                            'montant_dh' => $gain->montantDh,
                            'methode' => $gain->methode,
                            'donnees_calcul' => $gain->donneesCalcul,
                            'confiance' => $gain->confiance->value,
                            'periode' => $gain->periode,
                            'calcule_le' => $dateReference,
                        ],
                    );

                    $totalGains++;
                }
            }

            $this->cacheVersion->invalider($company->id);
        }

        $this->info(sprintf('%d entreprise(s) traitée(s), %d gain(s) enregistré(s)/mis à jour.', $companies->count(), $totalGains));

        return self::SUCCESS;
    }
}
