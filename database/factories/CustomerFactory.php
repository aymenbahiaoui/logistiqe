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
        // One draw for "has coordinates at all", not two independent ones —
        // a half-populated pair (latitude without longitude) is never a
        // realistic real-world state and would silently defeat any
        // consumer relying on both being set together (e.g.
        // App\Services\Transport\DeliveryCostCalculator).
        $aDesCoordonnees = fake()->boolean(50);

        return [
            'company_id' => Company::factory(),
            'nom' => fake()->company(),
            'ville' => $ville,
            'zone' => $zone,
            'adresse' => fake()->boolean(70) ? fake()->streetAddress() : null,
            'latitude' => $aDesCoordonnees ? fake()->latitude(27, 36) : null,
            'longitude' => $aDesCoordonnees ? fake()->longitude(-13, -1) : null,
        ];
    }
}
