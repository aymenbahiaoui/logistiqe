<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    protected $model = Sale::class;

    public function definition(): array
    {
        $ville = fake()->randomElement(array_keys(CustomerFactory::VILLES_ZONES));
        $zone = fake()->randomElement(CustomerFactory::VILLES_ZONES[$ville]);
        $quantite = fake()->randomFloat(3, 1, 50);

        return [
            'company_id' => Company::factory(),
            'date_vente' => fake()->dateTimeBetween('-6 months', 'now'),
            'product_id' => Product::factory(),
            'customer_id' => Customer::factory(),
            'quantite' => $quantite,
            'montant' => round($quantite * fake()->randomFloat(2, 5, 400), 2),
            'ville' => $ville,
            'zone' => $zone,
            'canal' => fake()->randomElement(['Vente directe', 'Téléphone', 'Application mobile', 'Grossiste', 'En ligne']),
        ];
    }
}
