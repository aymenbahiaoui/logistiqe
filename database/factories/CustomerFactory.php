<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * Villes marocaines cibles et leurs zones/quartiers plausibles.
     */
    public const VILLES_ZONES = [
        'Casablanca' => ['Maarif', 'Ain Sebaa', 'Sidi Bernoussi', 'Derb Sultan', 'Hay Hassani'],
        'Rabat' => ['Agdal', 'Hassan', 'Yacoub El Mansour', 'Hay Riad'],
        'Marrakech' => ['Guéliz', 'Medina', 'Sidi Youssef Ben Ali'],
        'Tanger' => ['Malabata', 'Beni Makada', 'Centre Ville'],
        'Fès' => ['Fès Médina', 'Fès Nouvelle Ville', 'Zouagha'],
        'Agadir' => ['Talborjt', 'Founty', 'Dakhla'],
    ];

    public function definition(): array
    {
        $ville = fake()->randomElement(array_keys(self::VILLES_ZONES));
        $zone = fake()->randomElement(self::VILLES_ZONES[$ville]);

        return [
            'company_id' => Company::factory(),
            'nom' => fake()->company(),
            'ville' => $ville,
            'zone' => $zone,
            'adresse' => fake()->boolean(70) ? fake()->streetAddress() : null,
            'latitude' => fake()->boolean(50) ? fake()->latitude(27, 36) : null,
            'longitude' => fake()->boolean(50) ? fake()->longitude(-13, -1) : null,
        ];
    }
}
