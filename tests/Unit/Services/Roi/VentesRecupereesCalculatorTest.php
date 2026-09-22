<?php

namespace Tests\Unit\Services\Roi;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Enums\MovementType;
use App\Enums\PurchaseOrderStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\Logistics\Confidence;
use App\Services\Roi\VentesRecupereesCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentesRecupereesCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $detection;

    private CarbonImmutable $echeance;

    private CarbonImmutable $reception;

    protected function setUp(): void
    {
        parent::setUp();

        $this->detection = CarbonImmutable::now()->subDays(30);
        $this->echeance = $this->detection->addDays(14);
        $this->reception = $this->detection->addDays(10);
    }

    public function test_a_stockout_genuinely_averted_is_counted(): void
    {
        [$company, $product] = $this->creerSocieteEtProduit();
        $alerte = $this->creerAlerte($company, $product);
        $this->creerSnapshot($company, $product);
        $this->creerCommande($company, $product, $this->reception);

        $gains = (new VentesRecupereesCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertCount(1, $gains);
        $this->assertSame($alerte->id, $gains[0]->sourceId);
        $this->assertGreaterThan(0.0, $gains[0]->montantDh);
    }

    public function test_no_gain_when_the_order_arrives_after_the_predicted_stockout_date(): void
    {
        [$company, $product] = $this->creerSocieteEtProduit();
        $this->creerAlerte($company, $product);
        $this->creerSnapshot($company, $product);
        // Réceptionnée APRÈS l'échéance de rupture prévue : la commande n'a
        // pas pu éviter la rupture.
        $this->creerCommande($company, $product, $this->echeance->addDays(5));

        $gains = (new VentesRecupereesCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }

    public function test_no_gain_when_no_purchase_order_follows_the_alert(): void
    {
        [$company, $product] = $this->creerSocieteEtProduit();
        $this->creerAlerte($company, $product);
        $this->creerSnapshot($company, $product);

        $gains = (new VentesRecupereesCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }

    public function test_no_gain_when_stock_still_reaches_zero_despite_the_order(): void
    {
        [$company, $product] = $this->creerSocieteEtProduit();
        $this->creerAlerte($company, $product);
        $this->creerSnapshot($company, $product);
        $this->creerCommande($company, $product, $this->reception);

        // Stock à détection = 40 ; cette sortie de 60 fait passer le solde
        // sous zéro avant la réception, malgré la commande.
        StockMovement::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'type' => MovementType::Sortie,
            'quantite' => 60,
            'motif' => 'Ventes',
            'date_mouvement' => $this->detection->addDays(3),
            'source' => null,
        ]);

        $gains = (new VentesRecupereesCalculator())->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }

    /**
     * @return array{0: Company, 1: Product}
     */
    private function creerSocieteEtProduit(): array
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subDays(90)]);
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'prix_vente' => 100.0,
            'prix_achat' => 60.0,
        ]);

        return [$company, $product];
    }

    private function creerAlerte(Company $company, Product $product): Alert
    {
        return Alert::create([
            'company_id' => $company->id,
            'type' => 'risque_rupture',
            'agent_emetteur' => 'agent_prevision',
            'niveau' => AlertLevel::ActionRequise,
            'alertable_type' => Product::class,
            'alertable_id' => $product->id,
            'titre' => 'Risque de rupture',
            'explication' => 'Le stock disponible est bas.',
            'action_recommandee' => 'Passer une commande.',
            'echeance' => $this->echeance->toDateString(),
            'statut' => AlertStatus::Traitee,
            'premiere_detection_le' => $this->detection,
            'derniere_detection_le' => $this->detection,
            'derniere_donnees' => [
                'stockDisponible' => 40.0,
                'joursAvantRupture' => 14,
                'quantiteRecommandee' => 150.0,
            ],
        ]);
    }

    private function creerSnapshot(Company $company, Product $product): ForecastSnapshot
    {
        return ForecastSnapshot::create([
            'company_id' => $company->id,
            'product_id' => $product->id,
            'genere_le' => $this->detection->subDay(),
            'horizon_jours' => 30,
            'periode_debut' => $this->detection->subDays(5),
            'periode_fin' => $this->detection->addDays(25),
            'quantite_prevue' => 150.0,
            'methode' => 'moyenne_mobile',
            'confiance' => Confidence::Elevee->value,
            'origine' => 'reel',
        ]);
    }

    private function creerCommande(Company $company, Product $product, CarbonImmutable $dateReception): PurchaseOrder
    {
        $commande = PurchaseOrder::create([
            'company_id' => $company->id,
            'supplier_id' => Supplier::factory()->create(['company_id' => $company->id])->id,
            'date_commande' => $this->detection->addDays(2),
            'date_promise' => $this->detection->addDays(9),
            'date_reception_reelle' => $dateReception,
            'statut' => PurchaseOrderStatus::Recue,
        ]);

        PurchaseOrderLine::create([
            'company_id' => $company->id,
            'purchase_order_id' => $commande->id,
            'product_id' => $product->id,
            'quantite_commandee' => 150.0,
            'quantite_recue' => 150.0,
        ]);

        return $commande;
    }
}
