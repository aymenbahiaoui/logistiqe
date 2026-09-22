<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\SupplierAlertGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Agent Approvisionnement's AlertGenerator
 * (App\Services\Alerts\Generators\SupplierAlertGenerator): recurring
 * lateness detection over a supplier's last N completed orders, N
 * configurable via CompanySettings::seuil_retards_recurrents_fournisseur
 * (default 3).
 */
class SupplierAlertGenerationTest extends TestCase
{
    use RefreshDatabase;

    private function creerCommandeComplete(Company $company, Supplier $supplier, string $dateCommande, int $joursRetard): PurchaseOrder
    {
        $commande = Carbon::parse($dateCommande);

        return PurchaseOrder::factory()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'date_commande' => $commande->toDateString(),
            'date_promise' => $commande->copy()->addDays(7)->toDateString(),
            'date_reception_reelle' => $commande->copy()->addDays(7 + $joursRetard)->toDateString(),
            'statut' => 'recue',
        ]);
    }

    public function test_default_threshold_of_three_late_orders_produces_the_exact_expected_message(): void
    {
        $company = Company::factory()->create();
        $supplier = Supplier::factory()->create(['company_id' => $company->id, 'nom' => 'Distrimark SARL']);

        $this->creerCommandeComplete($company, $supplier, '-40 days', 3);
        $this->creerCommandeComplete($company, $supplier, '-30 days', 2);
        $this->creerCommandeComplete($company, $supplier, '-20 days', 5);

        app(AlertEngine::class)->executer($company, new SupplierAlertGenerator);

        $alerte = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_approvisionnement')
            ->where('alertable_id', $supplier->id)
            ->firstOrFail();

        $this->assertSame('retards_recurrents_fournisseur', $alerte->type);
        $this->assertSame(AlertLevel::Vigilance, $alerte->niveau);
        $this->assertSame(AlertStatus::Ouverte, $alerte->statut);
        $this->assertSame(
            'Fournisseur Distrimark SARL : retards récurrents sur les trois dernières commandes.',
            $alerte->titre,
        );
    }

    public function test_no_alert_when_not_every_recent_order_was_late(): void
    {
        $company = Company::factory()->create();
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);

        $this->creerCommandeComplete($company, $supplier, '-40 days', 3);
        $this->creerCommandeComplete($company, $supplier, '-30 days', 0); // on time
        $this->creerCommandeComplete($company, $supplier, '-20 days', 5);

        app(AlertEngine::class)->executer($company, new SupplierAlertGenerator);

        $this->assertSame(
            0,
            Alert::where('company_id', $company->id)->where('agent_emetteur', 'agent_approvisionnement')->count(),
        );
    }

    public function test_no_alert_when_fewer_than_the_threshold_completed_orders_exist(): void
    {
        $company = Company::factory()->create();
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);

        $this->creerCommandeComplete($company, $supplier, '-10 days', 4);
        $this->creerCommandeComplete($company, $supplier, '-5 days', 4);

        app(AlertEngine::class)->executer($company, new SupplierAlertGenerator);

        $this->assertSame(
            0,
            Alert::where('company_id', $company->id)->where('agent_emetteur', 'agent_approvisionnement')->count(),
        );
    }

    /**
     * Règle métier : N est configurable par entreprise (ici N=2, différent
     * du défaut 3).
     */
    public function test_a_company_configured_threshold_different_from_the_default_is_respected(): void
    {
        $company = Company::factory()->create();
        CompanySettings::create([
            'company_id' => $company->id,
            'seuil_stock_faible_jours_couverture' => CompanySettings::DEFAUT_SEUIL_STOCK_FAIBLE_JOURS,
            'seuil_surstock_jours_couverture' => CompanySettings::DEFAUT_SEUIL_SURSTOCK_JOURS,
            'seuil_dlc_jours_avant_peremption' => CompanySettings::DEFAUT_SEUIL_DLC_JOURS,
            'rotation_faible_classe_abc' => CompanySettings::DEFAUT_ROTATION_FAIBLE_CLASSE_ABC,
            'seuil_retards_recurrents_fournisseur' => 2,
        ]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id, 'nom' => 'Sopriam Distribution']);

        // Only 2 late completed orders: would NOT trigger under the default
        // threshold of 3, but must trigger with this company's configured 2.
        $this->creerCommandeComplete($company, $supplier, '-20 days', 3);
        $this->creerCommandeComplete($company, $supplier, '-10 days', 4);

        app(AlertEngine::class)->executer($company, new SupplierAlertGenerator);

        $alerte = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_approvisionnement')
            ->where('alertable_id', $supplier->id)
            ->firstOrFail();

        $this->assertSame(
            'Fournisseur Sopriam Distribution : retards récurrents sur les deux dernières commandes.',
            $alerte->titre,
        );
    }

    /**
     * Isolation par périmètre (même discipline que
     * tests/Feature/StockAlertGenerationTest.php) : un recalcul restreint à
     * un fournisseur ne doit pas résoudre l'alerte encore valide d'un AUTRE
     * fournisseur.
     */
    public function test_perimeter_scoped_recompute_does_not_resolve_another_suppliers_alert(): void
    {
        $company = Company::factory()->create();
        $supplierA = Supplier::factory()->create(['company_id' => $company->id]);
        $supplierB = Supplier::factory()->create(['company_id' => $company->id]);

        foreach ([$supplierA, $supplierB] as $supplier) {
            $this->creerCommandeComplete($company, $supplier, '-40 days', 3);
            $this->creerCommandeComplete($company, $supplier, '-30 days', 2);
            $this->creerCommandeComplete($company, $supplier, '-20 days', 5);
        }

        app(AlertEngine::class)->executer($company, new SupplierAlertGenerator);

        $alerteB = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', 'agent_approvisionnement')
            ->where('alertable_id', $supplierB->id)
            ->firstOrFail();

        // Recompute scoped to supplier A only (e.g. after A's latest
        // reception) — supplier B must stay untouched.
        app(AlertEngine::class)->executer($company, new SupplierAlertGenerator, [$supplierA->id]);

        $alerteB->refresh();
        $this->assertSame(AlertStatus::Ouverte, $alerteB->statut);
    }
}
