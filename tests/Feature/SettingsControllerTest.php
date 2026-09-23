<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for App\Http\Controllers\SettingsController::updateContraintesCommerciales
 * — extended in Phase 2 §5 with the absorption/authorization thresholds.
 */
class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_the_commercial_constraints_persists_the_new_absorption_and_autorisation_thresholds(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->put(route('parametres.contraintes-commerciales'), [
                'marge_minimale_pourcentage' => 20.0,
                'remise_maximale_pourcentage' => 25.0,
                'budget_promotionnel_mensuel_dh' => 8000.0,
                'seuil_absorption_pourcentage' => 60.0,
                'seuil_remise_autorisation_manager_pourcentage' => 8.0,
                'seuil_remise_autorisation_owner_pourcentage' => 18.0,
            ])
            ->assertRedirect();

        $settings = CompanySettings::forCompany($company->id);
        $this->assertEqualsWithDelta(60.0, $settings->seuil_absorption_pourcentage, 0.01);
        $this->assertEqualsWithDelta(8.0, $settings->seuil_remise_autorisation_manager_pourcentage, 0.01);
        $this->assertEqualsWithDelta(18.0, $settings->seuil_remise_autorisation_owner_pourcentage, 0.01);
    }

    public function test_the_owner_threshold_must_be_at_least_the_manager_threshold(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->put(route('parametres.contraintes-commerciales'), [
                'marge_minimale_pourcentage' => 20.0,
                'remise_maximale_pourcentage' => 25.0,
                'budget_promotionnel_mensuel_dh' => 8000.0,
                'seuil_absorption_pourcentage' => 60.0,
                'seuil_remise_autorisation_manager_pourcentage' => 20.0,
                'seuil_remise_autorisation_owner_pourcentage' => 10.0,
            ])
            ->assertSessionHasErrors('seuil_remise_autorisation_owner_pourcentage');
    }
}
