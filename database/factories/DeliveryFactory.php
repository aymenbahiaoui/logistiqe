<?php

namespace Database\Factories;

use App\Enums\DeliveryStatus;
use App\Models\Company;
use App\Models\Delivery;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    protected $model = Delivery::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'vehicle_id' => Vehicle::factory(),
            'storage_zone_id' => null,
            'date_livraison' => fake()->dateTimeBetween('-1 month', '+2 weeks'),
            'ordre_tournee' => fake()->numberBetween(1, 10),
            'statut' => fake()->randomElement(DeliveryStatus::cases()),
        ];
    }
}
