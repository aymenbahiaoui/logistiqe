<?php

namespace Tests\Feature;

use App\Enums\DeliveryLineStatus;
use App\Models\Company;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for the per-stop tracking + manual reorder actions added to
 * App\Http\Controllers\DeliveryController (marquerLigne/monter/descendre),
 * backed by App\Services\Transport\DeliveryLineTracker.
 */
class DeliveryTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function creerLigne(Company $company, array $overrides = []): DeliveryLine
    {
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);

        return DeliveryLine::factory()->create(array_merge([
            'company_id' => $company->id,
            'delivery_id' => $delivery->id,
            'statut' => DeliveryLineStatus::EnAttente,
            'motif' => null,
        ], $overrides));
    }

    public function test_marking_a_line_as_delivered_requires_no_motif(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $ligne = $this->creerLigne($company);

        $this->actingAs($user)
            ->post(route('livraisons.lignes.marquer', $ligne->id), ['statut' => 'livree'])
            ->assertRedirect();

        $ligne->refresh();
        $this->assertSame(DeliveryLineStatus::Livree, $ligne->statut);
        $this->assertNull($ligne->motif);
    }

    /**
     * Règle métier : un motif est obligatoire pour marquer une ligne « non
     * livrée » — la mise à jour est rejetée avec le message français exact
     * si aucun motif n'est fourni.
     */
    public function test_marking_a_line_as_non_livree_without_a_motif_is_rejected(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $ligne = $this->creerLigne($company);

        $response = $this->actingAs($user)
            ->post(route('livraisons.lignes.marquer', $ligne->id), ['statut' => 'non_livree']);

        $response->assertSessionHasErrors([
            'motif' => 'Un motif est obligatoire pour marquer cette ligne « non livrée ».',
        ]);

        $this->assertSame(DeliveryLineStatus::EnAttente, $ligne->fresh()->statut);
    }

    public function test_marking_a_line_as_non_livree_with_a_motif_succeeds(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $ligne = $this->creerLigne($company);

        $this->actingAs($user)
            ->post(route('livraisons.lignes.marquer', $ligne->id), [
                'statut' => 'non_livree',
                'motif' => 'Client absent',
            ])
            ->assertRedirect();

        $ligne->refresh();
        $this->assertSame(DeliveryLineStatus::NonLivree, $ligne->statut);
        $this->assertSame('Client absent', $ligne->motif);
    }

    /**
     * Règle métier identique pour « reportée », avec le libellé français
     * correspondant dans le message d'erreur.
     */
    public function test_marking_a_line_as_reportee_without_a_motif_is_rejected_with_the_right_message(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $ligne = $this->creerLigne($company);

        $response = $this->actingAs($user)
            ->post(route('livraisons.lignes.marquer', $ligne->id), ['statut' => 'reportee']);

        $response->assertSessionHasErrors([
            'motif' => 'Un motif est obligatoire pour marquer cette ligne « reportée ».',
        ]);
    }

    public function test_marking_a_line_as_reportee_with_a_motif_succeeds(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $ligne = $this->creerLigne($company);

        $this->actingAs($user)
            ->post(route('livraisons.lignes.marquer', $ligne->id), [
                'statut' => 'reportee',
                'motif' => 'Route inondée, report au lendemain',
            ])
            ->assertRedirect();

        $ligne->refresh();
        $this->assertSame(DeliveryLineStatus::Reportee, $ligne->statut);
        $this->assertSame('Route inondée, report au lendemain', $ligne->motif);
    }

    public function test_correcting_a_line_back_to_livree_clears_the_previous_motif(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $ligne = $this->creerLigne($company, ['statut' => DeliveryLineStatus::NonLivree, 'motif' => 'Client absent']);

        $this->actingAs($user)
            ->post(route('livraisons.lignes.marquer', $ligne->id), ['statut' => 'livree'])
            ->assertRedirect();

        $ligne->refresh();
        $this->assertSame(DeliveryLineStatus::Livree, $ligne->statut);
        $this->assertNull($ligne->motif);
    }

    public function test_statut_must_be_a_known_value(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $ligne = $this->creerLigne($company);

        $this->actingAs($user)
            ->post(route('livraisons.lignes.marquer', $ligne->id), ['statut' => 'en_route_vers_la_lune'])
            ->assertSessionHasErrors(['statut' => 'Le statut est invalide.']);
    }

    public function test_monter_swaps_ordre_with_the_previous_line_of_the_same_delivery(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);
        $ligne1 = DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 1]);
        $ligne2 = DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 2]);

        $this->actingAs($user)->post(route('livraisons.lignes.monter', $ligne2->id))->assertRedirect();

        $this->assertSame(1, $ligne2->fresh()->ordre);
        $this->assertSame(2, $ligne1->fresh()->ordre);
    }

    public function test_descendre_swaps_ordre_with_the_next_line_of_the_same_delivery(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);
        $ligne1 = DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 1]);
        $ligne2 = DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 2]);

        $this->actingAs($user)->post(route('livraisons.lignes.descendre', $ligne1->id))->assertRedirect();

        $this->assertSame(2, $ligne1->fresh()->ordre);
        $this->assertSame(1, $ligne2->fresh()->ordre);
    }

    public function test_monter_on_the_first_line_is_a_no_op(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);
        $ligne1 = DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 1]);
        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 2]);

        $this->actingAs($user)->post(route('livraisons.lignes.monter', $ligne1->id))->assertRedirect();

        $this->assertSame(1, $ligne1->fresh()->ordre);
    }

    /**
     * Isolation multi-tenant : un utilisateur ne peut ni consulter ni
     * modifier une ligne de livraison d'une autre entreprise (404 via le
     * global scope BelongsToCompany appliqué au route model binding — même
     * convention que tests/Feature/VehicleCrudTest.php).
     */
    public function test_a_user_cannot_act_on_another_companys_delivery_line(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $ligneB = $this->creerLigne($companyB);

        $this->actingAs($userA)
            ->post(route('livraisons.lignes.marquer', $ligneB->id), ['statut' => 'livree'])
            ->assertNotFound();

        $this->actingAs($userA)->post(route('livraisons.lignes.monter', $ligneB->id))->assertNotFound();
        $this->actingAs($userA)->post(route('livraisons.lignes.descendre', $ligneB->id))->assertNotFound();

        $this->assertSame(DeliveryLineStatus::EnAttente, $ligneB->fresh()->statut);
    }
}
