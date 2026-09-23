<?php

namespace Tests\Unit\Services\Roi;

use App\Enums\Plan;
use App\Enums\TypeGainRoi;
use App\Models\Company;
use App\Models\PickingSession;
use App\Models\RoiGain;
use App\Services\Roi\RoiSummaryService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoiSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_company_with_less_than_one_month_of_activity_reports_en_cours_de_mesure(): void
    {
        $company = Company::factory()->create([
            'plan' => Plan::Business->value,
            'activated_at' => CarbonImmutable::now()->subDays(10),
        ]);

        $resume = app(RoiSummaryService::class)->resumer($company->id, CarbonImmutable::now());

        $this->assertTrue($resume->enCoursDeMesure);
        $this->assertNull($resume->roiMensuel);
        $this->assertNull($resume->roiCumule);
        $this->assertNull($resume->phraseNarrative);
    }

    public function test_economie_achat_reads_as_zero_when_the_surcharge_was_never_configured(): void
    {
        $company = Company::factory()->create([
            'plan' => Plan::Business->value,
            'activated_at' => CarbonImmutable::now()->subMonths(3),
        ]);

        // Un autre type de gain existe bel et bien ce mois-ci ; aucun
        // economie_achat n'a jamais été enregistré (majoration non
        // configurée) — le registre n'invente jamais ce chiffre.
        RoiGain::create([
            'company_id' => $company->id,
            'type' => TypeGainRoi::PerteEvitee,
            'source_type' => 'periode',
            'source_id' => (int) CarbonImmutable::now()->format('Ym'),
            'montant_dh' => 500.0,
            'methode' => 'Test',
            'donnees_calcul' => [],
            'confiance' => 'elevee',
            'periode' => CarbonImmutable::now()->startOfMonth(),
            'calcule_le' => CarbonImmutable::now(),
        ]);

        $resume = app(RoiSummaryService::class)->resumer($company->id, CarbonImmutable::now());

        $this->assertSame(0.0, $resume->gainsDuMoisParType[TypeGainRoi::EconomieAchat->value]);
        $this->assertSame(500.0, $resume->gainsDuMoisParType[TypeGainRoi::PerteEvitee->value]);
    }

    /**
     * Phase 2 §3 — App\Services\Entrepot\PickingStatsService unlocks the ROI
     * "entrepôt" KPI. Before any picking session is ever timed, it must
     * stay honestly "non disponible", never a fabricated estimate.
     */
    public function test_kpi_entrepot_is_not_available_without_any_timed_picking_session(): void
    {
        $company = Company::factory()->create([
            'plan' => Plan::Business->value,
            'activated_at' => CarbonImmutable::now()->subMonths(3),
        ]);

        $resume = app(RoiSummaryService::class)->resumer($company->id, CarbonImmutable::now());

        $this->assertFalse($resume->kpiEntrepot['disponible']);
        $this->assertNotNull($resume->kpiEntrepot['raison']);
        $this->assertNull($resume->kpiEntrepot['temps_moyen_par_ligne_secondes']);
        $this->assertSame(0, $resume->kpiEntrepot['nombre_sessions']);
    }

    public function test_kpi_entrepot_becomes_available_once_a_picking_session_has_been_timed(): void
    {
        $company = Company::factory()->create([
            'plan' => Plan::Business->value,
            'activated_at' => CarbonImmutable::now()->subMonths(3),
        ]);

        $debut = CarbonImmutable::now()->subDays(1);
        PickingSession::factory()->create([
            'company_id' => $company->id,
            'debut' => $debut,
            'fin' => $debut->addSeconds(300),
            'nombre_lignes' => 5,
        ]);

        $resume = app(RoiSummaryService::class)->resumer($company->id, CarbonImmutable::now());

        $this->assertTrue($resume->kpiEntrepot['disponible']);
        $this->assertNull($resume->kpiEntrepot['raison']);
        $this->assertEqualsWithDelta(60.0, $resume->kpiEntrepot['temps_moyen_par_ligne_secondes'], 0.01);
        $this->assertSame(1, $resume->kpiEntrepot['nombre_sessions']);
    }
}
