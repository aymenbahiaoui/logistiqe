<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Fiche fournisseur" — /fournisseurs/{supplier}
 * (App\Http\Controllers\SupplierController::show()).
 */
class FournisseurDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_renders_products_reliability_incidents_and_order_history(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id, 'delai_annonce_jours' => 10]);
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => $supplier->id, 'prix_achat' => 25]);

        $purchaseOrder = PurchaseOrder::factory()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'date_commande' => now()->subDays(20)->toDateString(),
            'date_promise' => now()->subDays(10)->toDateString(),
            'date_reception_reelle' => now()->subDays(8)->toDateString(),
            'statut' => 'recue',
        ]);
        PurchaseOrderLine::factory()->create([
            'company_id' => $company->id,
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $product->id,
            'quantite_commandee' => 50,
            'quantite_recue' => 45,
            'incident' => true,
            'motif_incident' => 'Quantité incorrecte',
        ]);

        $response = $this->actingAs($user)->get(route('fournisseurs.show', $supplier->id));

        $response->assertInertia(fn ($page) => $page
            ->component('FournisseurDetail')
            ->where('delaiAnnonceJours', 10)
            ->where('fiabilite.nombreIncidents', 1)
            ->has('produits', 1)
            ->has('incidents', 1)
            ->where('incidents.0.motif', 'Quantité incorrecte')
            ->has('commandes', 1)
            ->where('commandes.0.lignes.0.ecart', -5)
        );
    }

    public function test_a_user_cannot_view_another_companys_supplier_fiche(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $supplierB = Supplier::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($userA)->get(route('fournisseurs.show', $supplierB->id))->assertNotFound();
    }
}
