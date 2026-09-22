<?php

namespace Tests\Unit\Services\Roi;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Commercial\CustomerChurnDetector;
use App\Services\Roi\ClientsRecuperesCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientsRecuperesCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_who_returns_within_the_window_after_going_silent_is_counted(): void
    {
        [$company, $product, $customer] = $this->creerContexte();

        // 4 achats réguliers tous les 15 jours, puis 40 jours de silence
        // (au-delà du seuil de rupture de 30 jours), puis un retour dans la
        // fenêtre de 60 jours par défaut.
        foreach ([95, 80, 65, 50] as $joursAvant) {
            $this->creerVente($company, $product, $customer, $joursAvant, 800.0);
        }
        $this->creerVente($company, $product, $customer, 10, 900.0);

        $gains = (new ClientsRecuperesCalculator(new CustomerChurnDetector()))
            ->calculer($company->id, CarbonImmutable::now());

        $this->assertCount(1, $gains);
        $this->assertSame($customer->id, $gains[0]->sourceId);
        $this->assertGreaterThan(0.0, $gains[0]->montantDh);
    }

    public function test_no_gain_when_the_customer_returns_after_the_configured_window(): void
    {
        [$company, $product, $customer] = $this->creerContexte();

        foreach ([160, 145, 130, 115] as $joursAvant) {
            $this->creerVente($company, $product, $customer, $joursAvant, 800.0);
        }
        // Retour 100 jours après le dernier achat habituel : au-delà du
        // seuil de retour par défaut (60 jours).
        $this->creerVente($company, $product, $customer, 15, 900.0);

        $gains = (new ClientsRecuperesCalculator(new CustomerChurnDetector()))
            ->calculer($company->id, CarbonImmutable::now());

        $this->assertSame([], $gains);
    }

    public function test_the_gain_is_capped_at_the_customers_usual_volume(): void
    {
        [$company, $product, $customer] = $this->creerContexte();

        foreach ([95, 80, 65, 50] as $joursAvant) {
            $this->creerVente($company, $product, $customer, $joursAvant, 500.0);
        }
        // Le client revient en achetant BEAUCOUP plus que d'habitude.
        $this->creerVente($company, $product, $customer, 10, 5000.0);

        $gains = (new ClientsRecuperesCalculator(new CustomerChurnDetector()))
            ->calculer($company->id, CarbonImmutable::now());

        $this->assertCount(1, $gains);

        // Volume habituel (4 x 500 = 2000) / volume de retour (5000) = 0,4.
        // Marge brute du retour = 5000 - (10 x 60) = 4400. Plafonnée : 1760.
        $margeRetourNonPlafonnee = 4400.0;
        $this->assertSame(2000.0, $gains[0]->donneesCalcul['volume_habituel_dh']);
        $this->assertSame(5000.0, $gains[0]->donneesCalcul['volume_retour_dh']);
        $this->assertEqualsWithDelta(1760.0, $gains[0]->montantDh, 0.01);
        $this->assertLessThan($margeRetourNonPlafonnee, $gains[0]->montantDh);
    }

    public function test_the_same_return_is_never_counted_twice(): void
    {
        [$company, $product, $customer] = $this->creerContexte();

        foreach ([95, 80, 65, 50] as $joursAvant) {
            $this->creerVente($company, $product, $customer, $joursAvant, 800.0);
        }
        $this->creerVente($company, $product, $customer, 10, 900.0);

        $calculateur = new ClientsRecuperesCalculator(new CustomerChurnDetector());
        $premierAppel = $calculateur->calculer($company->id, CarbonImmutable::now());
        $secondAppel = $calculateur->calculer($company->id, CarbonImmutable::now());

        $this->assertCount(1, $premierAppel);
        $this->assertCount(1, $secondAppel);
        $this->assertSame($premierAppel[0]->sourceId, $secondAppel[0]->sourceId);
    }

    /**
     * @return array{0: Company, 1: Product, 2: Customer}
     */
    private function creerContexte(): array
    {
        $company = Company::factory()->create(['activated_at' => CarbonImmutable::now()->subDays(200)]);
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'prix_vente' => 100.0,
            'prix_achat' => 60.0,
        ]);
        $customer = Customer::factory()->create(['company_id' => $company->id]);

        return [$company, $product, $customer];
    }

    private function creerVente(Company $company, Product $product, Customer $customer, int $joursAvant, float $montant): Sale
    {
        return Sale::create([
            'company_id' => $company->id,
            'date_vente' => CarbonImmutable::now()->subDays($joursAvant)->toDateString(),
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'quantite' => 10,
            'montant' => $montant,
            'ville' => $customer->ville,
            'zone' => $customer->zone,
            'canal' => 'Vente directe',
        ]);
    }
}
