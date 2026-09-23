<?php

namespace Tests\Feature\Commercial;

use App\Enums\SalesTargetScope;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for the Phase 2 §5 extension of
 * App\Console\Commands\AnalyzeSalesUnderperformanceCommand: marque and
 * global scope coverage, previously a documented gap (see
 * docs/rapport-avancement.md's prior "limitation documentée").
 *
 * Cheapest, most deterministic way to force a non-"Aucune" situation without
 * engineering a precise weekly decline pattern: a SalesTarget with a large
 * montant_cible_dh and zero realized sales this month always yields
 * "en retard sur objectif" regardless of historique — see
 * App\Services\Commercial\SousPerformanceAnalyzer::analyser().
 */
class AnalyzeSalesUnderperformanceCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_marque_missing_its_monthly_objectif_produces_a_marque_scoped_alert(): void
    {
        $company = Company::factory()->create();
        Product::factory()->create(['company_id' => $company->id, 'actif' => true, 'marque' => 'Atlas']);

        SalesTarget::create([
            'company_id' => $company->id,
            'periode' => now()->startOfMonth()->toDateString(),
            'portee' => SalesTargetScope::Marque->value,
            'portee_reference' => 'Atlas',
            'montant_cible_dh' => 100000.0,
        ]);

        $this->artisan('ventes:analyser-sous-performance', ['--company' => $company->id])->assertExitCode(0);

        $alert = Alert::where('company_id', $company->id)
            ->where('type', 'sous_performance_commerciale')
            ->where('titre', 'like', '%la marque Atlas%')
            ->first();

        $this->assertNotNull($alert, 'Expected a marque-scoped sous-performance alert to be created.');
        $this->assertNull($alert->alertable_type);
        $this->assertContains($alert->derniere_donnees['situation'], ['retard_objectif', 'combinaison']);
    }

    public function test_the_whole_company_missing_its_global_monthly_objectif_produces_a_global_scoped_alert(): void
    {
        $company = Company::factory()->create();
        Product::factory()->create(['company_id' => $company->id, 'actif' => true]);

        SalesTarget::create([
            'company_id' => $company->id,
            'periode' => now()->startOfMonth()->toDateString(),
            'portee' => SalesTargetScope::Global->value,
            'portee_reference' => 'global',
            'montant_cible_dh' => 500000.0,
        ]);

        $this->artisan('ventes:analyser-sous-performance', ['--company' => $company->id])->assertExitCode(0);

        $alert = Alert::where('company_id', $company->id)
            ->where('type', 'sous_performance_commerciale')
            ->where('titre', 'like', '%ensemble de la société%')
            ->first();

        $this->assertNotNull($alert, 'Expected a global-scoped sous-performance alert to be created.');
        $this->assertNull($alert->alertable_type);
    }

    public function test_a_gamme_without_any_target_is_still_evaluated_on_historique_alone(): void
    {
        // Guards the pre-existing gamme coverage still works unchanged
        // alongside the new marque/global loops.
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id, 'actif' => true, 'gamme' => 'Boissons']);

        // A steady, non-declining sales history: no target, no decline ->
        // no situation at all, for either produit or gamme.
        for ($i = 0; $i < 56; $i++) {
            Sale::factory()->create([
                'company_id' => $company->id,
                'product_id' => $product->id,
                'date_vente' => now()->subDays($i)->toDateString(),
                'quantite' => 10,
                'montant' => 500,
            ]);
        }

        $this->artisan('ventes:analyser-sous-performance', ['--company' => $company->id])->assertExitCode(0);

        $this->assertSame(0, Alert::where('company_id', $company->id)->where('type', 'sous_performance_commerciale')->count());
    }
}
