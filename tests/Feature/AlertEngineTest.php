<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\AlertHistoryEntry;
use App\Models\Company;
use App\Models\Product;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\AlertGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * App\Services\Alerts\AlertEngine is the single orchestrator every agent
 * (Agent Prévision, Agent Stock) goes through — these tests exercise it
 * directly, via a minimal fake AlertGenerator, so the dedup/reopen/resolve
 * rules are verified independently of any specific agent's own candidate-
 * building logic (that's covered separately for each agent, e.g.
 * tests/Feature/RunForecastCommandTest.php,
 * tests/Feature/StockAlertGenerationTest.php).
 */
class AlertEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_brand_new_candidate_creates_an_alert_with_detection_timestamps_and_history(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        $generator = $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['stock' => 10]),
        ]);

        app(AlertEngine::class)->executer($company, $generator);

        $alert = Alert::where('company_id', $company->id)->firstOrFail();

        $this->assertSame(AlertStatus::Ouverte, $alert->statut);
        $this->assertNotNull($alert->premiere_detection_le);
        $this->assertNotNull($alert->derniere_detection_le);
        $this->assertSame(['stock' => 10], $alert->derniere_donnees);

        $this->assertSame(1, $alert->historique()->count());
        $this->assertSame('creee', $alert->historique()->firstOrFail()->evenement);
    }

    public function test_running_the_same_situation_twice_updates_the_same_open_alert_without_duplicating(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);
        $engine = app(AlertEngine::class);

        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 20]),
        ]));

        $premiere = Alert::where('company_id', $company->id)->firstOrFail();
        $premiereDetection = $premiere->premiere_detection_le;

        // Identical situation, no-op content: must not spam a second history
        // entry.
        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 20]),
        ]));

        $this->assertSame(1, Alert::where('company_id', $company->id)->count());
        $alert = Alert::where('company_id', $company->id)->firstOrFail();
        $this->assertSame($premiere->id, $alert->id);
        $this->assertTrue($alert->premiere_detection_le->equalTo($premiereDetection));
        $this->assertSame(1, $alert->historique()->count(), 'no-op update must not log a new history entry');

        // A genuine value change must be logged.
        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 5]),
        ]));

        $alert->refresh();
        $this->assertSame(1, Alert::where('company_id', $company->id)->count());
        $this->assertSame(2, $alert->historique()->count(), 'a meaningful data change must log a mise_a_jour entry');
        $this->assertSame('mise_a_jour', $alert->historique()->latest('id')->first()->evenement);
    }

    public function test_a_situation_that_stops_being_produced_is_automatically_resolved(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);
        $engine = app(AlertEngine::class);

        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 20]),
        ]));

        // Next run: the generator no longer reports this situation at all.
        $engine->executer($company, $this->fakeGenerator([]));

        $alert = Alert::where('company_id', $company->id)->firstOrFail();
        $this->assertSame(AlertStatus::Traitee, $alert->statut);
        $this->assertSame('resolue_automatiquement', $alert->historique()->latest('id')->first()->evenement);
    }

    /**
     * The correctness-critical rule: a perimeter-restricted run (e.g. Agent
     * Stock recomputing ONE product after a stock movement) must NEVER
     * auto-resolve another, un-recomputed product's still-open alert just
     * because this run's perimeter didn't include it.
     */
    public function test_a_perimeter_restricted_run_does_not_resolve_an_alert_outside_the_perimeter(): void
    {
        $company = Company::factory()->create();
        $productA = Product::factory()->create(['company_id' => $company->id]);
        $productB = Product::factory()->create(['company_id' => $company->id]);
        $engine = app(AlertEngine::class);

        // Full-scope run: both products get an open alert.
        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($productA->id, AlertLevel::Vigilance, ['jours' => 20]),
            $this->candidat($productB->id, AlertLevel::Vigilance, ['jours' => 20]),
        ]));

        $alertB = Alert::where('company_id', $company->id)->where('alertable_id', $productB->id)->firstOrFail();

        // Perimeter-restricted run for product A ONLY: product A's situation
        // has disappeared, product B is simply outside this run's scope
        // (never mentioned at all, not even as "resolved").
        $engine->executer(
            $company,
            $this->fakeGenerator([]),
            perimetre: [$productA->id],
        );

        $alertA = Alert::where('company_id', $company->id)->where('alertable_id', $productA->id)->firstOrFail();
        $this->assertSame(AlertStatus::Traitee, $alertA->statut, 'product A was in the perimeter and disappeared: must resolve');

        $alertB->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alertB->statut, 'product B was outside the perimeter: must stay untouched');
    }

    public function test_reopening_a_traitee_alert_keeps_the_original_first_detection_timestamp(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);
        $engine = app(AlertEngine::class);

        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 20]),
        ]));

        $alert = Alert::where('company_id', $company->id)->firstOrFail();
        $premiereDetectionOriginale = $alert->premiere_detection_le;
        $alert->update(['statut' => AlertStatus::Traitee]);

        $this->travel(2)->days();

        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 3]),
        ]));

        $this->assertSame(1, Alert::where('company_id', $company->id)->count(), 'recurrence must reopen the SAME row');
        $alert->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alert->statut);
        $this->assertTrue($alert->premiere_detection_le->equalTo($premiereDetectionOriginale), 'premiere_detection_le must not reset');
        $this->assertTrue($alert->derniere_detection_le->greaterThan($premiereDetectionOriginale));
        $this->assertSame('reouverte', $alert->historique()->latest('id')->first()->evenement);
    }

    /**
     * Judgment call implemented: an alert the user explicitly IGNORED stays
     * ignored on mere recurrence of the same situation (their decision is
     * respected), unless the new candidate's niveau is a genuine escalation
     * beyond what they dismissed.
     */
    public function test_an_ignored_alert_stays_ignored_when_the_same_situation_recurs_without_escalation(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);
        $engine = app(AlertEngine::class);

        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 20]),
        ]));

        $alert = Alert::where('company_id', $company->id)->firstOrFail();
        $alert->update(['statut' => AlertStatus::Ignoree, 'motif_ignoree' => 'Connu, sous contrôle.']);

        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 18]),
        ]));

        $alert->refresh();
        $this->assertSame(AlertStatus::Ignoree, $alert->statut, 'no escalation: the user decision must be respected');
    }

    public function test_an_ignored_alert_reopens_when_the_recurring_situation_escalates(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);
        $engine = app(AlertEngine::class);

        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::Vigilance, ['jours' => 20]),
        ]));

        $alert = Alert::where('company_id', $company->id)->firstOrFail();
        $alert->update(['statut' => AlertStatus::Ignoree, 'motif_ignoree' => 'Connu, sous contrôle.']);

        // Escalated: ActionRequise is strictly worse than the ignored
        // alert's stored Vigilance niveau.
        $engine->executer($company, $this->fakeGenerator([
            $this->candidat($product->id, AlertLevel::ActionRequise, ['jours' => 2]),
        ]));

        $alert->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alert->statut, 'a genuine escalation must reopen even an ignored alert');
        $this->assertSame(AlertLevel::ActionRequise, $alert->niveau);

        $derniereEntree = $alert->historique()->latest('id')->first();
        $this->assertSame('reouverte', $derniereEntree->evenement);
        $this->assertSame('escalade_depuis_ignoree', $derniereEntree->donnees['_reouverture'] ?? null);
    }

    private function candidat(int $productId, AlertLevel $niveau, array $donnees): AlertCandidate
    {
        return new AlertCandidate(
            type: 'test_situation',
            niveau: $niveau,
            alertableType: Product::class,
            alertableId: $productId,
            titre: 'Titre de test',
            explication: 'Explication de test — pourquoi c\'est important.',
            actionRecommandee: 'Action recommandée de test.',
            echeance: null,
            donnees: $donnees,
        );
    }

    /**
     * @param  AlertCandidate[]  $candidats
     */
    private function fakeGenerator(array $candidats): AlertGenerator
    {
        return new class($candidats) implements AlertGenerator
        {
            public function __construct(private readonly array $candidats) {}

            public function nomAgent(): string
            {
                return 'agent_test';
            }

            public function genererAlertes(Company $company, ?array $perimetre = null): array
            {
                return $this->candidats;
            }
        };
    }
}
