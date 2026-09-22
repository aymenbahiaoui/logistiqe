<?php

namespace Tests\Feature\Entrepot;

use App\Models\Company;
use App\Models\PickingSession;
use App\Models\StorageZone;
use App\Models\User;
use App\Services\Entrepot\PickingStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for App\Services\Entrepot\PickingStatsService — the "KPI
 * entrepôt" aggregator over completed App\Models\PickingSession rows, and
 * its derived "signal de réimplantation" (slowest zone by average
 * time-per-line, only once statistically meaningful).
 */
class PickingStatsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_resume_returns_zeroed_result_when_there_are_no_completed_sessions(): void
    {
        $company = Company::factory()->create();

        $stats = app(PickingStatsService::class)->resume($company);

        $this->assertSame(0, $stats->nombreSessions);
        $this->assertNull($stats->tempsMoyenParLigneSecondes);
        $this->assertNull($stats->zoneLaPlusLenteNom);
    }

    public function test_an_open_session_without_a_fin_is_excluded_from_the_averages(): void
    {
        $company = Company::factory()->create();
        PickingSession::factory()->create(['company_id' => $company->id, 'fin' => null]);

        $stats = app(PickingStatsService::class)->resume($company);

        $this->assertSame(0, $stats->nombreSessions);
    }

    public function test_temps_moyen_par_ligne_is_the_total_duration_over_the_total_lines(): void
    {
        $company = Company::factory()->create();
        $debut = now()->subDays(1);

        // 600 seconds for 10 lines -> 60 s/ligne
        PickingSession::factory()->create([
            'company_id' => $company->id,
            'debut' => $debut,
            'fin' => (clone $debut)->addSeconds(600),
            'nombre_lignes' => 10,
            'nombre_unites' => 100,
        ]);

        $stats = app(PickingStatsService::class)->resume($company);

        $this->assertSame(1, $stats->nombreSessions);
        $this->assertEqualsWithDelta(60.0, $stats->tempsMoyenParLigneSecondes, 0.01);
        $this->assertEqualsWithDelta(6.0, $stats->tempsMoyenParUniteSecondes, 0.01);
        $this->assertEqualsWithDelta(600.0, $stats->tempsMoyenParCommandeSecondes, 0.01);
    }

    public function test_sessions_older_than_the_rolling_window_are_excluded(): void
    {
        $company = Company::factory()->create();

        PickingSession::factory()->create([
            'company_id' => $company->id,
            'debut' => now()->subDays(200),
            'fin' => now()->subDays(200)->addMinutes(10),
        ]);

        $stats = app(PickingStatsService::class)->resume($company);

        $this->assertSame(0, $stats->nombreSessions);
    }

    /**
     * Règle métier : le "signal de réimplantation" (zone la plus lente)
     * n'apparaît qu'à partir de 3 sessions terminées pour cette zone —
     * en dessous, l'échantillon n'est pas statistiquement significatif.
     */
    public function test_the_slowest_zone_signal_only_appears_once_it_has_enough_sessions(): void
    {
        $company = Company::factory()->create();
        $zoneLente = StorageZone::factory()->create(['company_id' => $company->id]);
        $debut = now()->subDays(1);

        // Only 2 sessions for this slow zone: below the significance threshold.
        for ($i = 0; $i < 2; $i++) {
            PickingSession::factory()->create([
                'company_id' => $company->id,
                'zone_principale_id' => $zoneLente->id,
                'debut' => $debut,
                'fin' => (clone $debut)->addSeconds(1000),
                'nombre_lignes' => 1,
            ]);
        }

        $stats = app(PickingStatsService::class)->resume($company);

        $this->assertNull($stats->zoneLaPlusLenteNom);
    }

    public function test_the_slowest_zone_signal_surfaces_the_zone_with_the_highest_average_time_per_line(): void
    {
        $company = Company::factory()->create();
        $zoneRapide = StorageZone::factory()->create(['company_id' => $company->id]);
        $zoneLente = StorageZone::factory()->create(['company_id' => $company->id]);
        $debut = now()->subDays(1);

        for ($i = 0; $i < 3; $i++) {
            PickingSession::factory()->create([
                'company_id' => $company->id,
                'zone_principale_id' => $zoneRapide->id,
                'debut' => $debut,
                'fin' => (clone $debut)->addSeconds(30),
                'nombre_lignes' => 1,
            ]);
            PickingSession::factory()->create([
                'company_id' => $company->id,
                'zone_principale_id' => $zoneLente->id,
                'debut' => $debut,
                'fin' => (clone $debut)->addSeconds(300),
                'nombre_lignes' => 1,
            ]);
        }

        $stats = app(PickingStatsService::class)->resume($company);

        $this->assertSame($zoneLente->nom, $stats->zoneLaPlusLenteNom);
        $this->assertEqualsWithDelta(300.0, $stats->zoneLaPlusLenteTempsParLigneSecondes, 0.01);
    }

    public function test_par_preparateur_groups_sessions_by_the_preparing_user(): void
    {
        $company = Company::factory()->create();
        $preparateur = User::factory()->create(['company_id' => $company->id]);
        $debut = now()->subDays(1);

        PickingSession::factory()->count(2)->create([
            'company_id' => $company->id,
            'preparateur_id' => $preparateur->id,
            'debut' => $debut,
            'fin' => (clone $debut)->addMinutes(5),
            'nombre_lignes' => 5,
        ]);

        $stats = app(PickingStatsService::class)->resume($company);

        $this->assertCount(1, $stats->parPreparateur);
        $this->assertSame($preparateur->name, $stats->parPreparateur[0]['nom']);
        $this->assertSame(2, $stats->parPreparateur[0]['nombreSessions']);
    }
}
