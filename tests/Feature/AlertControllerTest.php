<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The three user-triggered actions on an Alert (App\Http\Controllers\
 * AlertController) plus the shared "unreadAlertsCount" Inertia badge
 * (App\Http\Middleware\HandleInertiaRequests).
 */
class AlertControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_marquer_traitee_closes_the_alert_and_logs_history_with_the_acting_user(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $alert = $this->creerAlerte($company, AlertStatus::Ouverte);

        $this->actingAs($user)
            ->post(route('alertes.marquer-traitee', $alert->id))
            ->assertRedirect();

        $alert->refresh();
        $this->assertSame(AlertStatus::Traitee, $alert->statut);

        $entree = $alert->historique()->latest('id')->first();
        $this->assertSame('marquee_traitee', $entree->evenement);
        $this->assertSame($user->id, $entree->auteur_id);
    }

    public function test_ignorer_requires_a_motif_and_stores_it(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $alert = $this->creerAlerte($company, AlertStatus::Ouverte);

        $this->actingAs($user)
            ->post(route('alertes.ignorer', $alert->id), [])
            ->assertSessionHasErrors('motif');

        $this->actingAs($user)
            ->post(route('alertes.ignorer', $alert->id), ['motif' => 'Faux positif connu.'])
            ->assertRedirect();

        $alert->refresh();
        $this->assertSame(AlertStatus::Ignoree, $alert->statut);
        $this->assertSame('Faux positif connu.', $alert->motif_ignoree);

        $entree = $alert->historique()->latest('id')->first();
        $this->assertSame('ignoree', $entree->evenement);
        $this->assertSame('Faux positif connu.', $entree->donnees['motif'] ?? null);
    }

    public function test_reporter_requires_a_future_date_and_keeps_the_alert_open(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $alert = $this->creerAlerte($company, AlertStatus::Ouverte);

        $this->actingAs($user)
            ->post(route('alertes.reporter', $alert->id), ['reportee_jusqu_au' => now()->toDateString()])
            ->assertSessionHasErrors('reportee_jusqu_au');

        $dateFuture = now()->addDays(5)->toDateString();

        $this->actingAs($user)
            ->post(route('alertes.reporter', $alert->id), ['reportee_jusqu_au' => $dateFuture])
            ->assertRedirect();

        $alert->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alert->statut);
        $this->assertSame($dateFuture, $alert->reportee_jusqu_au->format('Y-m-d'));

        $entree = $alert->historique()->latest('id')->first();
        $this->assertSame('reportee', $entree->evenement);
    }

    public function test_a_user_cannot_act_on_another_companys_alert(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $alerteB = $this->creerAlerte($companyB, AlertStatus::Ouverte);

        $this->actingAs($userA)
            ->post(route('alertes.marquer-traitee', $alerteB->id))
            ->assertNotFound();

        $alerteB->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alerteB->statut);
    }

    public function test_unread_alerts_count_only_counts_open_non_deferred_vigilance_or_action_requise_alerts(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        // Counted: ouverte + vigilance, ouverte + action_requise.
        $this->creerAlerte($company, AlertStatus::Ouverte, AlertLevel::Vigilance);
        $this->creerAlerte($company, AlertStatus::Ouverte, AlertLevel::ActionRequise);

        // Not counted: traitee, ignoree, and a deferred-to-the-future ouverte alert.
        $this->creerAlerte($company, AlertStatus::Traitee, AlertLevel::ActionRequise);
        $this->creerAlerte($company, AlertStatus::Ignoree, AlertLevel::ActionRequise);
        $this->creerAlerte($company, AlertStatus::Ouverte, AlertLevel::Vigilance, now()->addDays(3)->toDateString());

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertInertia(fn ($page) => $page->where('unreadAlertsCount', 2));
    }

    private function creerAlerte(
        Company $company,
        AlertStatus $statut,
        AlertLevel $niveau = AlertLevel::Vigilance,
        ?string $reporteeJusquAu = null,
    ): Alert {
        return Alert::create([
            'company_id' => $company->id,
            'type' => 'test_situation',
            'agent_emetteur' => 'agent_test',
            'niveau' => $niveau,
            'alertable_type' => null,
            'alertable_id' => null,
            'titre' => 'Titre de test',
            'explication' => 'Explication de test.',
            'action_recommandee' => 'Action de test.',
            'echeance' => null,
            'statut' => $statut,
            'premiere_detection_le' => now(),
            'derniere_detection_le' => now(),
            'reportee_jusqu_au' => $reporteeJusquAu,
        ]);
    }
}
