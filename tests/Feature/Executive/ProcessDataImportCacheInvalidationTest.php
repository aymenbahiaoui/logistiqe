<?php

namespace Tests\Feature\Executive;

use App\Enums\DataImportStatus;
use App\Jobs\ProcessDataImport;
use App\Models\Company;
use App\Models\DataImport;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * A successful import writes real Sale/Product/StockItem rows that feed
 * ExecutiveSummaryService's cached résumé directly — independent of the
 * (async, dispatched-but-not-run-here) RecalculateStockClassification job —
 * so ProcessDataImport must bump the version itself on success.
 */
class ProcessDataImportCacheInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cache_is_invalidated_after_a_successful_import(): void
    {
        Storage::fake('local');
        $company = Company::factory()->create();

        $csv = "Référence,Désignation,Gamme,Marque,Unité,Prix d'achat,Prix de vente\n"
            ."REF-1,Produit Un,Alimentaire,MarqueX,unité,10,15\n";
        Storage::disk('local')->put('imports/products-cache-invalidation.csv', $csv);

        $dataImport = DataImport::factory()->create([
            'company_id' => $company->id,
            'type' => 'produits',
            'fichier' => 'imports/products-cache-invalidation.csv',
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

        $cacheVersion = app(ExecutiveSummaryCacheVersion::class);
        $avant = $cacheVersion->version($company->id);

        app()->call([new ProcessDataImport($dataImport->id), 'handle']);

        $this->assertGreaterThan($avant, $cacheVersion->version($company->id));
    }

    public function test_cache_is_not_invalidated_when_nothing_valid_was_imported(): void
    {
        Storage::fake('local');
        $company = Company::factory()->create();

        // No mapped columns at all -> every row is rejected, `valides` stays 0.
        $csv = "Référence,Désignation,Gamme,Marque,Unité,Prix d'achat,Prix de vente\n"
            .",,,,,,\n";
        Storage::disk('local')->put('imports/products-empty.csv', $csv);

        $dataImport = DataImport::factory()->create([
            'company_id' => $company->id,
            'type' => 'produits',
            'fichier' => 'imports/products-empty.csv',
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

        $cacheVersion = app(ExecutiveSummaryCacheVersion::class);
        $avant = $cacheVersion->version($company->id);

        app()->call([new ProcessDataImport($dataImport->id), 'handle']);

        $this->assertSame($avant, $cacheVersion->version($company->id));
    }
}
