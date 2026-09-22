<?php

namespace Tests\Unit\Services\Roi;

use App\Models\Company;
use App\Models\DlcLossHistoryEntry;
use App\Services\Roi\PertesEviteesCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PertesEviteesCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_gain_is_detected_value_minus_actually_lost_value(): void
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subMonths(3)]);

        $entry = DlcLossHistoryEntry::create([
            'company_id' => $company->id,
            'mois' => CarbonImmutable::now()->startOfMonth()->toDateString(),
            'valeur_a_risque_detectee' => 5000.0,
            'valeur_reellement_perdue' => 1200.0,
        ]);

        $gains = (new PertesEviteesCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertCount(1, $gains);
        $this->assertSame($entry->id, $gains[0]->sourceId);
        $this->assertEqualsWithDelta(3800.0, $gains[0]->montantDh, 0.01);
    }

    public function test_never_negative_when_losses_exceed_the_detected_value(): void
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subMonths(3)]);

        DlcLossHistoryEntry::create([
            'company_id' => $company->id,
            'mois' => CarbonImmutable::now()->startOfMonth()->toDateString(),
            'valeur_a_risque_detectee' => 500.0,
            'valeur_reellement_perdue' => 900.0,
        ]);

        $gains = (new PertesEviteesCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }

    public function test_ignores_months_before_activation(): void
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subDays(10)]);

        DlcLossHistoryEntry::create([
            'company_id' => $company->id,
            'mois' => CarbonImmutable::now()->subMonths(2)->startOfMonth()->toDateString(),
            'valeur_a_risque_detectee' => 5000.0,
            'valeur_reellement_perdue' => 100.0,
        ]);

        $gains = (new PertesEviteesCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }
}
