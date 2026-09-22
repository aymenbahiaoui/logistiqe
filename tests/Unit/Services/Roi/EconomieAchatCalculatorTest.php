<?php

namespace Tests\Unit\Services\Roi;

use App\Enums\PurchaseOrderStatus;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\Roi\EconomieAchatCalculator;
use App\Services\Roi\Support\CommandeUrgenteClassifier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EconomieAchatCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_no_gain_when_the_surcharge_parameter_is_not_configured(): void
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subDays(90)]);
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);

        // Beaucoup de commandes urgentes avant activation, aucune après —
        // un vrai signal existe, mais sans le paramètre de majoration
        // configuré, aucun gain ne doit jamais être inventé.
        $this->creerCommandes($company, $supplier, joursAvant: 100, nombre: 5, delaiJours: 2);
        $this->creerCommandes($company, $supplier, joursAvant: 10, nombre: 5, delaiJours: 20);

        $gains = (new EconomieAchatCalculator(new CommandeUrgenteClassifier()))
            ->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }

    public function test_counts_a_gain_when_the_urgent_order_rate_genuinely_improved(): void
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subDays(90)]);
        CompanySettings::forCompany($company->id)->fill(['company_id' => $company->id, 'majoration_commande_urgente_dh' => 500.0])->save();
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);

        $this->creerCommandes($company, $supplier, joursAvant: 100, nombre: 5, delaiJours: 2);
        $this->creerCommandes($company, $supplier, joursAvant: 10, nombre: 5, delaiJours: 20);

        $gains = (new EconomieAchatCalculator(new CommandeUrgenteClassifier()))
            ->calculer($company->id, CarbonImmutable::now());

        $this->assertCount(1, $gains);
        $this->assertGreaterThan(0.0, $gains[0]->montantDh);
    }

    public function test_no_gain_when_the_urgent_order_rate_did_not_improve(): void
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subDays(90)]);
        CompanySettings::forCompany($company->id)->fill(['company_id' => $company->id, 'majoration_commande_urgente_dh' => 500.0])->save();
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);

        $this->creerCommandes($company, $supplier, joursAvant: 100, nombre: 5, delaiJours: 20);
        $this->creerCommandes($company, $supplier, joursAvant: 10, nombre: 5, delaiJours: 20);

        $gains = (new EconomieAchatCalculator(new CommandeUrgenteClassifier()))
            ->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }

    private function creerCommandes(Company $company, Supplier $supplier, int $joursAvant, int $nombre, int $delaiJours): void
    {
        for ($i = 0; $i < $nombre; $i++) {
            $dateCommande = CarbonImmutable::now()->subDays($joursAvant + $i);

            PurchaseOrder::create([
                'company_id' => $company->id,
                'supplier_id' => $supplier->id,
                'date_commande' => $dateCommande,
                'date_promise' => $dateCommande->addDays($delaiJours),
                'date_reception_reelle' => null,
                'statut' => PurchaseOrderStatus::Envoyee,
            ]);
        }
    }
}
