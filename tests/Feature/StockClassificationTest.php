<?php

namespace Tests\Feature;

use App\Enums\DataImportStatus;
use App\Enums\StockClassificationStatus;
use App\Jobs\ProcessDataImport;
use App\Jobs\RecalculateStockClassification;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\DataImport;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Sale;
use App\Models\StockClassification;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StorageZone;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Feature-level tests for Agent Stock: the on-demand/automatic recompute
 * triggers, company_settings defaults, and the RisqueRupture ->
 * PurchaseOrder proposal flow. Pure classification-decision rules (the 6
 * statuses, precedence, custom thresholds) are covered at the unit level in
 * tests/Unit/Services/Inventory/StockClassifierTest.php — this file covers
 * the Eloquent-adapter wiring around it.
 */
class StockClassificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Règle métier : sans ligne `company_settings` existante pour une
     * entreprise, CompanySettings::forCompany() renvoie les seuils par
     * défaut documentés plutôt qu'un null à vérifier chez l'appelant.
     */
    public function test_company_settings_defaults_apply_when_no_row_exists(): void
    {
        $company = Company::factory()->create();

        $settings = CompanySettings::forCompany($company->id);

        $this->assertFalse($settings->exists);
        $this->assertSame(CompanySettings::DEFAUT_SEUIL_STOCK_FAIBLE_JOURS, $settings->seuil_stock_faible_jours_couverture);
        $this->assertSame(CompanySettings::DEFAUT_SEUIL_SURSTOCK_JOURS, $settings->seuil_surstock_jours_couverture);
        $this->assertSame(CompanySettings::DEFAUT_SEUIL_DLC_JOURS, $settings->seuil_dlc_jours_avant_peremption);
        $this->assertSame(CompanySettings::DEFAUT_ROTATION_FAIBLE_CLASSE_ABC, $settings->rotation_faible_classe_abc);
    }

    /**
     * Règle métier : quand une ligne `company_settings` personnalisée existe
     * pour l'entreprise, CompanySettings::forCompany() la renvoie telle
     * quelle plutôt que les valeurs par défaut.
     */
    public function test_company_settings_returns_the_persisted_row_when_it_exists(): void
    {
        $company = Company::factory()->create();
        CompanySettings::create([
            'company_id' => $company->id,
            'seuil_stock_faible_jours_couverture' => 45,
            'seuil_surstock_jours_couverture' => 200,
            'seuil_dlc_jours_avant_peremption' => 60,
            'rotation_faible_classe_abc' => 'B',
        ]);

        $settings = CompanySettings::forCompany($company->id);

        $this->assertTrue($settings->exists);
        $this->assertSame(45, $settings->seuil_stock_faible_jours_couverture);
        $this->assertSame('B', $settings->rotation_faible_classe_abc);
    }

    /**
     * Règle métier : l'enregistrement d'un mouvement de stock déclenche
     * automatiquement (via App\Observers\StockMovementObserver) le recalcul
     * du classement du produit concerné, sans appel manuel.
     */
    public function test_recompute_after_a_stock_movement_updates_the_classification(): void
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'actif' => true,
            'supplier_id' => null,
            'prix_achat' => 10,
        ]);
        $stockItem = StockItem::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite_disponible' => 1000,
            'dlc' => null,
        ]);

        // 40 days of steady sales (10 units/day) ending yesterday — enough
        // calendar history for the nominal (non-degraded) reorder-point
        // calculation, same pattern as RunForecastCommandTest.
        for ($i = 1; $i <= 40; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 10,
            ]);
        }

        RecalculateStockClassification::dispatch($company->id, [$product->id]);

        $classification = StockClassification::where('company_id', $company->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
        $this->assertSame(StockClassificationStatus::StockNormal, $classification->statut);

        // Simulate a stock adjustment bringing the product below its reorder
        // point (~70 units: 10/day x 7 days lead time), logged as a stock
        // movement — the observer must recompute automatically, with no
        // manual dispatch here.
        $stockItem->update(['quantite_disponible' => 50]);
        StockMovement::factory()->create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'quantite' => 50,
        ]);

        $classification->refresh();
        $this->assertSame(StockClassificationStatus::RisqueRupture, $classification->statut);
        $this->assertGreaterThan(0.0, (float) $classification->quantite_suggeree);
    }

    /**
     * Règle métier (isolation multi-tenant) : le recalcul déclenché à la fin
     * d'un import réussi ne doit produire des classements QUE pour
     * l'entreprise concernée par cet import, jamais pour une autre.
     */
    public function test_recompute_after_an_import_updates_classifications_for_the_affected_company_only(): void
    {
        Storage::fake('local');

        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $productA = Product::factory()->create(['company_id' => $companyA->id, 'reference' => 'REF-A', 'actif' => true]);
        $productB = Product::factory()->create(['company_id' => $companyB->id, 'reference' => 'REF-B', 'actif' => true]);

        StorageZone::factory()->create(['company_id' => $companyA->id, 'nom' => 'Entrepot A']);
        StockItem::factory()->create(['company_id' => $companyB->id, 'product_id' => $productB->id, 'quantite_disponible' => 10]);

        $csv = "Référence produit,Zone de stockage,Quantité disponible\n"
            ."REF-A,Entrepot A,500\n";
        Storage::disk('local')->put('imports/stock-scoping.csv', $csv);

        $dataImport = DataImport::factory()->create([
            'company_id' => $companyA->id,
            'type' => 'stocks',
            'fichier' => 'imports/stock-scoping.csv',
            'mapping_colonnes' => [
                'reference_produit' => 0,
                'zone_stockage' => 1,
                'quantite_disponible' => 2,
            ],
            'statut' => DataImportStatus::EnAttente,
            'lignes_ok' => 0,
            'lignes_ko' => 0,
        ]);

        app()->call([new ProcessDataImport($dataImport->id), 'handle']);

        $this->assertSame(
            1,
            StockClassification::where('company_id', $companyA->id)->where('product_id', $productA->id)->count(),
        );
        $this->assertSame(0, StockClassification::where('company_id', $companyB->id)->count());
    }

    /**
     * Règle métier : accepter une proposition RisqueRupture crée exactement
     * un bon de commande brouillon + une ligne, avec la quantité et le
     * fournisseur suggérés — et un second clic (double soumission) ne crée
     * pas de doublon (idempotence via firstOrCreate sur la clé naturelle,
     * voir StockClassificationController::accepterProposition).
     */
    public function test_accepting_a_risque_rupture_proposal_creates_exactly_one_draft_purchase_order(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => 'owner']);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => $supplier->id]);

        $classification = StockClassification::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'statut' => StockClassificationStatus::RisqueRupture->value,
            'raison' => 'peu importe',
            'action_recommandee' => 'Passer une commande de 200 unités.',
            'echeance' => now()->addDays(10)->toDateString(),
            'quantite_suggeree' => 200,
            'fournisseur_suggere_id' => $supplier->id,
            'cout_estime' => 2000,
            'confiance' => 'elevee',
            'calcule_le' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('stock.accepter-proposition', $classification->id))
            ->assertRedirect();

        $this->assertSame(1, PurchaseOrder::where('company_id', $company->id)->count());
        $purchaseOrder = PurchaseOrder::where('company_id', $company->id)->firstOrFail();
        $this->assertSame('brouillon', $purchaseOrder->statut->value);
        $this->assertSame($supplier->id, $purchaseOrder->supplier_id);

        $this->assertSame(1, PurchaseOrderLine::where('company_id', $company->id)->count());
        $line = PurchaseOrderLine::where('company_id', $company->id)->firstOrFail();
        $this->assertSame($product->id, $line->product_id);
        $this->assertSame('200.000', (string) $line->quantite_commandee);
        $this->assertSame('0.000', (string) $line->quantite_recue);

        // Double submission: must not create a second draft order or line.
        $this->actingAs($user)
            ->post(route('stock.accepter-proposition', $classification->id))
            ->assertRedirect();

        $this->assertSame(1, PurchaseOrder::where('company_id', $company->id)->count());
        $this->assertSame(1, PurchaseOrderLine::where('company_id', $company->id)->count());
    }

    /**
     * Règle métier (regroupement par fournisseur) : deux propositions
     * RisqueRupture pour DEUX PRODUITS DIFFÉRENTS du MÊME fournisseur,
     * acceptées séparément, atterrissent comme deux lignes sur le MÊME bon
     * de commande brouillon — "pour limiter les frais et atteindre les
     * minimums de commande" — plutôt que de créer un bon de commande par
     * acceptation (voir StockClassificationController::accepterProposition()).
     */
    public function test_accepting_risque_rupture_proposals_for_two_products_from_the_same_supplier_lands_on_the_same_draft_order(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id, 'role' => 'owner']);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);
        $productA = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => $supplier->id]);
        $productB = Product::factory()->create(['company_id' => $company->id, 'supplier_id' => $supplier->id]);

        $classificationA = StockClassification::create([
            'company_id' => $company->id,
            'product_id' => $productA->id,
            'statut' => StockClassificationStatus::RisqueRupture->value,
            'raison' => 'peu importe',
            'action_recommandee' => 'Passer une commande de 100 unités.',
            'echeance' => now()->addDays(10)->toDateString(),
            'quantite_suggeree' => 100,
            'fournisseur_suggere_id' => $supplier->id,
            'cout_estime' => 1000,
            'confiance' => 'elevee',
            'calcule_le' => now(),
        ]);

        $classificationB = StockClassification::create([
            'company_id' => $company->id,
            'product_id' => $productB->id,
            'statut' => StockClassificationStatus::RisqueRupture->value,
            'raison' => 'peu importe',
            'action_recommandee' => 'Passer une commande de 50 unités.',
            'echeance' => now()->addDays(10)->toDateString(),
            'quantite_suggeree' => 50,
            'fournisseur_suggere_id' => $supplier->id,
            'cout_estime' => 500,
            'confiance' => 'elevee',
            'calcule_le' => now(),
        ]);

        // First acceptance: opens the supplier's draft order.
        $this->actingAs($user)
            ->post(route('stock.accepter-proposition', $classificationA->id))
            ->assertRedirect();

        $this->assertSame(1, PurchaseOrder::where('company_id', $company->id)->count());
        $purchaseOrder = PurchaseOrder::where('company_id', $company->id)->firstOrFail();

        // Second acceptance, a SEPARATE request, DIFFERENT product, SAME
        // supplier: must reuse the same draft order rather than creating a
        // second one.
        $this->actingAs($user)
            ->post(route('stock.accepter-proposition', $classificationB->id))
            ->assertRedirect();

        $this->assertSame(1, PurchaseOrder::where('company_id', $company->id)->count());
        $this->assertSame($purchaseOrder->id, PurchaseOrder::where('company_id', $company->id)->firstOrFail()->id);

        $this->assertSame(2, PurchaseOrderLine::where('purchase_order_id', $purchaseOrder->id)->count());
        $this->assertDatabaseHas('purchase_order_lines', [
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $productA->id,
            'quantite_commandee' => 100,
        ]);
        $this->assertDatabaseHas('purchase_order_lines', [
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $productB->id,
            'quantite_commandee' => 50,
        ]);
    }
}
