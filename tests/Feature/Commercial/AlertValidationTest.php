<?php

namespace Tests\Feature\Commercial;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Enums\Role;
use App\Models\Alert;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for App\Http\Controllers\AlertController::valider() — Phase 2 §5
 * "niveaux d'autorisation" server-side enforcement.
 */
class AlertValidationTest extends TestCase
{
    use RefreshDatabase;

    private function creerAlerteAvecNiveauRequis(Company $company, ?string $niveauAutorisationRequis): Alert
    {
        return Alert::create([
            'company_id' => $company->id,
            'type' => 'sous_performance_commerciale',
            'agent_emetteur' => 'agent_prevision',
            'niveau' => AlertLevel::ActionRequise,
            'alertable_type' => null,
            'alertable_id' => null,
            'titre' => 'Sous-performance commerciale — Produit test',
            'explication' => 'Explication de test.',
            'action_recommandee' => 'Réduction tarifaire de 15%.',
            'statut' => AlertStatus::Ouverte,
            'premiere_detection_le' => now(),
            'derniere_detection_le' => now(),
            'derniere_donnees' => ['niveauAutorisationRequis' => $niveauAutorisationRequis],
        ]);
    }

    public function test_an_operator_cannot_validate_a_remise_requiring_manager_authorization(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => Role::Operator]);
        $alert = $this->creerAlerteAvecNiveauRequis($company, 'manager');

        $this->actingAs($user)
            ->post(route('alertes.valider', $alert->id))
            ->assertSessionHas('error');

        $alert->refresh();
        $this->assertNull($alert->valide_par_user_id);
        $this->assertNull($alert->valide_le);
    }

    public function test_a_manager_can_validate_a_remise_requiring_manager_authorization(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => Role::Manager]);
        $alert = $this->creerAlerteAvecNiveauRequis($company, 'manager');

        $this->actingAs($user)
            ->post(route('alertes.valider', $alert->id))
            ->assertRedirect();

        $alert->refresh();
        $this->assertSame($user->id, $alert->valide_par_user_id);
        $this->assertNotNull($alert->valide_le);

        $entree = $alert->historique()->latest('id')->first();
        $this->assertSame('validee', $entree->evenement);
        $this->assertSame($user->id, $entree->auteur_id);
    }

    public function test_a_manager_cannot_validate_a_remise_requiring_owner_authorization(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => Role::Manager]);
        $alert = $this->creerAlerteAvecNiveauRequis($company, 'owner');

        $this->actingAs($user)
            ->post(route('alertes.valider', $alert->id))
            ->assertSessionHas('error');

        $this->assertNull($alert->fresh()->valide_par_user_id);
    }

    public function test_an_owner_can_validate_a_remise_requiring_owner_authorization(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        $alert = $this->creerAlerteAvecNiveauRequis($company, 'owner');

        $this->actingAs($user)
            ->post(route('alertes.valider', $alert->id))
            ->assertRedirect();

        $this->assertSame($user->id, $alert->fresh()->valide_par_user_id);
    }

    public function test_an_operator_can_validate_when_no_authorization_is_required(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => Role::Operator]);
        $alert = $this->creerAlerteAvecNiveauRequis($company, null);

        $this->actingAs($user)
            ->post(route('alertes.valider', $alert->id))
            ->assertRedirect();

        $this->assertSame($user->id, $alert->fresh()->valide_par_user_id);
    }

    public function test_validation_persists_across_a_subsequent_alert_field_refresh(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => Role::Manager]);
        $alert = $this->creerAlerteAvecNiveauRequis($company, 'manager');

        $this->actingAs($user)->post(route('alertes.valider', $alert->id))->assertRedirect();

        // Simulate the nightly sweep refreshing every OTHER field on this
        // still-open alert (see App\Services\Alerts\AlertEngine::mettreAJour) —
        // it must never touch valide_par_user_id/valide_le.
        $alert->refresh();
        $alert->fill(['derniere_donnees' => ['niveauAutorisationRequis' => 'manager'], 'explication' => 'Mise à jour nocturne.']);
        $alert->save();

        $alert->refresh();
        $this->assertSame($user->id, $alert->valide_par_user_id);
        $this->assertNotNull($alert->valide_le);
    }
}
