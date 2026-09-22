<?php

namespace Tests\Feature;

use App\Jobs\ProcessDataImport;
use App\Models\Company;
use App\Models\DataImport;
use App\Models\ImportColumnMapping;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Extends the CompanyScope isolation pattern from CompanyScopeTest.php /
 * BusinessModelsCompanyScopeTest.php onto the import feature: a data import
 * belongs to one company, its remembered column mapping belongs to one
 * company, and — most importantly — running an import for Company A must
 * never write into or overwrite Company B's rows, even when a natural key
 * collides (same product reference in both companies). A regression here
 * would be a critical cross-tenant data leak per CLAUDE.md.
 */
class DataImportCompanyScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_import_scope_isolates_companies(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $userA = User::factory()->create(['company_id' => $companyA->id, 'role' => 'owner']);
        $userB = User::factory()->create(['company_id' => $companyB->id, 'role' => 'owner']);

        DataImport::factory()->create(['company_id' => $companyA->id, 'user_id' => $userA->id, 'type' => 'produits']);
        DataImport::factory()->create(['company_id' => $companyB->id, 'user_id' => $userB->id, 'type' => 'ventes']);

        $this->actingAs($userA);

        $imports = DataImport::all();

        $this->assertCount(1, $imports);
        $this->assertSame('produits', $imports->first()->type);
    }

    public function test_import_column_mapping_scope_isolates_companies(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        ImportColumnMapping::create(['company_id' => $companyA->id, 'type' => 'produits', 'mapping' => ['ref' => 'reference']]);
        ImportColumnMapping::create(['company_id' => $companyB->id, 'type' => 'produits', 'mapping' => ['nom' => 'designation']]);

        $userB = User::factory()->create(['company_id' => $companyB->id, 'role' => 'owner']);
        $this->actingAs($userB);

        $mappings = ImportColumnMapping::all();

        $this->assertCount(1, $mappings);
        $this->assertSame($companyB->id, $mappings->first()->company_id);
    }

    public function test_running_an_import_for_company_a_never_writes_into_company_bs_products(): void
    {
        Storage::fake('local');
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        // Company B already has a product with the exact same reference —
        // the import for company A must create its OWN row, not overwrite B's.
        Product::factory()->create([
            'company_id' => $companyB->id,
            'reference' => 'REF-1',
            'designation' => 'Produit existant B',
        ]);

        $csv = "Référence,Désignation,Gamme,Marque,Unité,Prix d'achat,Prix de vente\n"
            ."REF-1,Nouveau produit A,Alimentaire,MarqueX,unité,10,15\n";
        Storage::disk('local')->put('imports/scope-test.csv', $csv);

        $dataImport = DataImport::factory()->create([
            'company_id' => $companyA->id,
            'type' => 'produits',
            'fichier' => 'imports/scope-test.csv',
            'mapping_colonnes' => [
                'reference' => 0,
                'designation' => 1,
                'gamme' => 2,
                'marque' => 3,
                'unite' => 4,
                'prix_achat' => 5,
                'prix_vente' => 6,
            ],
        ]);

        app()->call([new ProcessDataImport($dataImport->id), 'handle']);

        $productA = Product::withoutGlobalScopes()->where('company_id', $companyA->id)->where('reference', 'REF-1')->first();
        $productB = Product::withoutGlobalScopes()->where('company_id', $companyB->id)->where('reference', 'REF-1')->first();

        $this->assertNotNull($productA);
        $this->assertSame('Nouveau produit A', $productA->designation);

        $this->assertNotNull($productB);
        $this->assertSame('Produit existant B', $productB->designation);
        $this->assertSame(1, Product::withoutGlobalScopes()->where('company_id', $companyB->id)->count());
    }
}
