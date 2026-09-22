<?php

namespace Tests\Feature;

use App\Enums\DataImportStatus;
use App\Jobs\ProcessDataImport;
use App\Models\Company;
use App\Models\DataImport;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The most important test for this feature per CLAUDE.md's idempotency
 * requirement: re-running ProcessDataImport on the same file twice (as
 * happens on a "relancer" retry, or if the job is redispatched) must not
 * create duplicate rows. ImportWriter enforces this via updateOrCreate on
 * each type's natural key (see ImportWriter/RowValidator for the key
 * chosen per type).
 */
class ProcessDataImportIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_rerunning_a_products_import_does_not_duplicate_rows(): void
    {
        Storage::fake('local');
        $company = Company::factory()->create();

        $csv = "Référence,Désignation,Gamme,Marque,Unité,Prix d'achat,Prix de vente\n"
            ."REF-1,Produit Un,Alimentaire,MarqueX,unité,10,15\n"
            ."REF-2,Produit Deux,Alimentaire,MarqueY,unité,20,30\n";
        Storage::disk('local')->put('imports/products-idempotency.csv', $csv);

        $dataImport = DataImport::factory()->create([
            'company_id' => $company->id,
            'type' => 'produits',
            'fichier' => 'imports/products-idempotency.csv',
            'mapping_colonnes' => [
                'reference' => 0,
                'designation' => 1,
                'gamme' => 2,
                'marque' => 3,
                'unite' => 4,
                'prix_achat' => 5,
                'prix_vente' => 6,
            ],
            'statut' => DataImportStatus::EnAttente,
            'lignes_ok' => 0,
            'lignes_ko' => 0,
        ]);

        $this->runJob($dataImport->id);
        $this->assertSame(2, Product::withoutGlobalScopes()->where('company_id', $company->id)->count());

        // Re-run the exact same import (simulating a "relancer" retry).
        $this->runJob($dataImport->id);
        $this->assertSame(2, Product::withoutGlobalScopes()->where('company_id', $company->id)->count());

        $dataImport->refresh();
        $this->assertSame(DataImportStatus::Termine, $dataImport->statut);
        $this->assertSame(2, $dataImport->lignes_ok);
        $this->assertSame(0, $dataImport->lignes_ko);

        $product = Product::withoutGlobalScopes()->where('company_id', $company->id)->where('reference', 'REF-1')->first();
        $this->assertSame('Produit Un', $product->designation);
    }

    public function test_rerunning_a_sales_import_does_not_duplicate_rows(): void
    {
        Storage::fake('local');
        $company = Company::factory()->create();
        Product::factory()->create(['company_id' => $company->id, 'reference' => 'REF-1']);

        $csv = "Produit,Date,Quantite,Montant,Ville,Zone,Canal\n"
            ."REF-1,2026-01-05,3,150,Casablanca,Nord,Boutique\n";
        Storage::disk('local')->put('imports/sales-idempotency.csv', $csv);

        $dataImport = DataImport::factory()->create([
            'company_id' => $company->id,
            'type' => 'ventes',
            'fichier' => 'imports/sales-idempotency.csv',
            'mapping_colonnes' => [
                'reference_produit' => 0,
                'date_vente' => 1,
                'quantite' => 2,
                'montant' => 3,
                'ville' => 4,
                'zone' => 5,
                'canal' => 6,
            ],
            'statut' => DataImportStatus::EnAttente,
            'lignes_ok' => 0,
            'lignes_ko' => 0,
        ]);

        $this->runJob($dataImport->id);
        $this->assertSame(1, Sale::withoutGlobalScopes()->where('company_id', $company->id)->count());

        $this->runJob($dataImport->id);
        $this->assertSame(1, Sale::withoutGlobalScopes()->where('company_id', $company->id)->count());

        $sale = Sale::withoutGlobalScopes()->where('company_id', $company->id)->first();
        $this->assertSame('150.00', (string) $sale->montant);
    }

    private function runJob(int $dataImportId): void
    {
        app()->call([new ProcessDataImport($dataImportId), 'handle']);
    }
}
