<?php

namespace Tests\Feature\Roi;

use App\Models\Company;
use App\Models\DlcLossHistoryEntry;
use App\Models\RoiGain;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * `roi:calculer` end-to-end via App\Models\RoiGain's unique constraint on
 * (company_id, type, source_type, source_id) — mirrors the proof pattern
 * already established by tests/Feature/Geographie/GeographieAlertGenerationTest.php
 * for a different nightly command.
 */
class RoiGainRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_replaying_the_command_never_creates_a_duplicate_gain(): void
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subMonths(2)]);

        DlcLossHistoryEntry::create([
            'company_id' => $company->id,
            'mois' => CarbonImmutable::now()->startOfMonth()->toDateString(),
            'valeur_a_risque_detectee' => 4000.0,
            'valeur_reellement_perdue' => 1000.0,
        ]);

        $this->artisan('roi:calculer', ['--company' => $company->id])->assertExitCode(0);
        $this->artisan('roi:calculer', ['--company' => $company->id])->assertExitCode(0);

        $this->assertSame(1, RoiGain::where('company_id', $company->id)->where('type', 'perte_evitee')->count());
        $this->assertEqualsWithDelta(3000.0, (float) RoiGain::where('company_id', $company->id)->first()->montant_dh, 0.01);
    }

    public function test_a_companys_gains_never_leak_into_another_companys_registry(): void
    {
        $companyA = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subMonths(2)]);
        $companyB = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subMonths(2)]);

        DlcLossHistoryEntry::create([
            'company_id' => $companyA->id,
            'mois' => CarbonImmutable::now()->startOfMonth()->toDateString(),
            'valeur_a_risque_detectee' => 4000.0,
            'valeur_reellement_perdue' => 1000.0,
        ]);

        $this->artisan('roi:calculer', ['--company' => $companyA->id])->assertExitCode(0);
        $this->artisan('roi:calculer', ['--company' => $companyB->id])->assertExitCode(0);

        $this->assertSame(1, RoiGain::where('company_id', $companyA->id)->count());
        $this->assertSame(0, RoiGain::where('company_id', $companyB->id)->count());
    }
}
