<?php

namespace Tests\Feature\Plans;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\DataImport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Prompt 16 — the "imports par mois" quantitative limit
 * (App\Services\Plans\QuotaTracker::importsCeMois(), enforced in
 * DataImportController::store()). Reaching the monthly limit blocks only a
 * NEW import from starting — existing imports and their data are untouched.
 */
class DataImportQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_an_import_succeeds_while_under_the_plan_monthly_limit(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->post(route('imports.store'), [
            'fichier' => UploadedFile::fake()->create('produits.csv', 10, 'text/csv'),
            'type' => 'produits',
        ]);

        $response->assertRedirect();
        $response->assertSessionMissing('error');
        $this->assertSame(1, DataImport::where('company_id', $company->id)->count());
    }

    public function test_starting_an_import_is_blocked_once_the_monthly_limit_is_reached_without_losing_existing_imports(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);
        $user = User::factory()->create(['company_id' => $company->id]);

        // Plan::Essential::limiteImportsParMois() is 5.
        DataImport::factory()->count(5)->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->post(route('imports.store'), [
            'fichier' => UploadedFile::fake()->create('produits.csv', 10, 'text/csv'),
            'type' => 'produits',
        ]);

        $response->assertRedirect(route('imports.create'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Limite atteinte', session('error'));
        $this->assertSame(5, DataImport::where('company_id', $company->id)->count());
    }

    public function test_imports_from_a_previous_month_do_not_count_toward_this_months_limit(): void
    {
        $company = Company::factory()->create(['plan' => Plan::Essential]);
        $user = User::factory()->create(['company_id' => $company->id]);

        DataImport::factory()->count(5)->create([
            'company_id' => $company->id,
            'created_at' => now()->subMonth(),
            'updated_at' => now()->subMonth(),
        ]);

        $response = $this->actingAs($user)->post(route('imports.store'), [
            'fichier' => UploadedFile::fake()->create('produits.csv', 10, 'text/csv'),
            'type' => 'produits',
        ]);

        $response->assertRedirect();
        $response->assertSessionMissing('error');
        $this->assertSame(6, DataImport::where('company_id', $company->id)->count());
    }
}
