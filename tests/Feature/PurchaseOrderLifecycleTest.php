<?php

namespace Tests\Feature;

use App\Enums\PurchaseOrderStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Full purchase-order lifecycle (App\Http\Controllers\AchatController's new
 * envoyer/confirmer/recevoir/annuler actions, backed by
 * App\Services\Achats\PurchaseOrderLifecycleService and
 * App\Services\Achats\PurchaseOrderReceptionService):
 *
 *   brouillon -> envoyee -> confirmee -> partiellement_recue -> recue
 *                                    \-> annulee (blocked once received)
 */
class PurchaseOrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function creerCommandeBrouillon(Company $company, Supplier $supplier, Product $product, float $quantite = 100.0): PurchaseOrder
    {
        $purchaseOrder = PurchaseOrder::create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'date_commande' => now()->toDateString(),
            'date_promise' => now()->addDays(7)->toDateString(),
            'statut' => PurchaseOrderStatus::Brouillon->value,
        ]);

        PurchaseOrderLine::create([
            'company_id' => $company->id,
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $product->id,
            'quantite_commandee' => $quantite,
            'quantite_recue' => 0,
        ]);

        return $purchaseOrder;
    }

    public function test_full_lifecycle_brouillon_to_envoyee_to_confirmee_to_partiellement_recue_to_recue(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $purchaseOrder = $this->creerCommandeBrouillon($company, $supplier, $product, 100);
        $ligne = $purchaseOrder->lines()->firstOrFail();

        $this->actingAs($user)->post(route('achats.envoyer', $purchaseOrder->id))->assertRedirect();
        $this->assertSame(PurchaseOrderStatus::Envoyee, $purchaseOrder->fresh()->statut);

        $this->actingAs($user)->post(route('achats.confirmer', $purchaseOrder->id))->assertRedirect();
        $this->assertSame(PurchaseOrderStatus::Confirmee, $purchaseOrder->fresh()->statut);

        // Partial reception: only 60 of the 100 units.
        $this->actingAs($user)->post(route('achats.recevoir', $purchaseOrder->id), [
            'date_reception_reelle' => now()->toDateString(),
            'lignes' => [
                ['purchase_order_line_id' => $ligne->id, 'quantite_recue' => 60, 'incident' => false],
            ],
        ])->assertRedirect();

        $purchaseOrder->refresh();
        $this->assertSame(PurchaseOrderStatus::PartiellementRecue, $purchaseOrder->statut);
        $this->assertSame('60.000', (string) $ligne->fresh()->quantite_recue);

        // Second, completing reception: the remaining 40 units.
        $this->actingAs($user)->post(route('achats.recevoir', $purchaseOrder->id), [
            'date_reception_reelle' => now()->toDateString(),
            'lignes' => [
                ['purchase_order_line_id' => $ligne->id, 'quantite_recue' => 40, 'incident' => true, 'motif_incident' => 'Produit endommagé'],
            ],
        ])->assertRedirect();

        $purchaseOrder->refresh();
        $ligne->refresh();
        $this->assertSame(PurchaseOrderStatus::Recue, $purchaseOrder->statut);
        $this->assertSame('100.000', (string) $ligne->quantite_recue);
        $this->assertTrue($ligne->incident);
        $this->assertSame('Produit endommagé', $ligne->motif_incident);
    }

    public function test_receiving_the_full_quantity_in_one_go_marks_the_order_fully_received(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $purchaseOrder = $this->creerCommandeBrouillon($company, $supplier, $product, 50);
        $ligne = $purchaseOrder->lines()->firstOrFail();

        $purchaseOrder->update(['statut' => PurchaseOrderStatus::Confirmee->value]);

        $this->actingAs($user)->post(route('achats.recevoir', $purchaseOrder->id), [
            'lignes' => [
                ['purchase_order_line_id' => $ligne->id, 'quantite_recue' => 50, 'incident' => false],
            ],
        ])->assertRedirect();

        $this->assertSame(PurchaseOrderStatus::Recue, $purchaseOrder->fresh()->statut);
    }

    public function test_envoyer_is_rejected_when_the_order_is_not_in_brouillon(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $purchaseOrder = $this->creerCommandeBrouillon($company, $supplier, $product);
        $purchaseOrder->update(['statut' => PurchaseOrderStatus::Envoyee->value]);

        $this->actingAs($user)
            ->post(route('achats.envoyer', $purchaseOrder->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(PurchaseOrderStatus::Envoyee, $purchaseOrder->fresh()->statut);
    }

    public function test_confirmer_is_rejected_when_the_order_is_still_in_brouillon(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $purchaseOrder = $this->creerCommandeBrouillon($company, $supplier, $product);

        $this->actingAs($user)
            ->post(route('achats.confirmer', $purchaseOrder->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(PurchaseOrderStatus::Brouillon, $purchaseOrder->fresh()->statut);
    }

    public function test_recevoir_is_rejected_before_the_order_is_confirmed(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $purchaseOrder = $this->creerCommandeBrouillon($company, $supplier, $product);
        $purchaseOrder->update(['statut' => PurchaseOrderStatus::Envoyee->value]);
        $ligne = $purchaseOrder->lines()->firstOrFail();

        $this->actingAs($user)
            ->post(route('achats.recevoir', $purchaseOrder->id), [
                'lignes' => [
                    ['purchase_order_line_id' => $ligne->id, 'quantite_recue' => 10, 'incident' => false],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(PurchaseOrderStatus::Envoyee, $purchaseOrder->fresh()->statut);
        $this->assertSame('0.000', (string) $ligne->fresh()->quantite_recue);
    }

    public function test_annuler_is_blocked_once_a_reception_has_been_recorded(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $purchaseOrder = $this->creerCommandeBrouillon($company, $supplier, $product, 20);
        $purchaseOrder->update(['statut' => PurchaseOrderStatus::PartiellementRecue->value]);

        $this->actingAs($user)
            ->post(route('achats.annuler', $purchaseOrder->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(PurchaseOrderStatus::PartiellementRecue, $purchaseOrder->fresh()->statut);
    }

    public function test_annuler_succeeds_from_brouillon_envoyee_or_confirmee(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id]);
        $purchaseOrder = $this->creerCommandeBrouillon($company, $supplier, $product);
        $purchaseOrder->update(['statut' => PurchaseOrderStatus::Confirmee->value]);

        $this->actingAs($user)->post(route('achats.annuler', $purchaseOrder->id))->assertRedirect();

        $this->assertSame(PurchaseOrderStatus::Annulee, $purchaseOrder->fresh()->statut);
    }

    /**
     * Isolation multi-tenant : un utilisateur ne peut agir sur une commande
     * d'une autre entreprise (même convention que
     * tests/Feature/SupplierCrudTest.php : 404 via le global scope
     * BelongsToCompany appliqué au route model binding).
     */
    public function test_a_user_cannot_act_on_another_companys_purchase_order(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $supplierB = Supplier::factory()->create(['company_id' => $companyB->id]);
        $productB = Product::factory()->create(['company_id' => $companyB->id]);
        $purchaseOrderB = $this->creerCommandeBrouillon($companyB, $supplierB, $productB);

        $this->actingAs($userA)->post(route('achats.envoyer', $purchaseOrderB->id))->assertNotFound();
        $this->actingAs($userA)->post(route('achats.confirmer', $purchaseOrderB->id))->assertNotFound();
        $this->actingAs($userA)->post(route('achats.annuler', $purchaseOrderB->id))->assertNotFound();
        $this->actingAs($userA)->post(route('achats.recevoir', $purchaseOrderB->id), ['lignes' => []])->assertNotFound();

        $this->assertSame(PurchaseOrderStatus::Brouillon, $purchaseOrderB->fresh()->statut);
    }
}
