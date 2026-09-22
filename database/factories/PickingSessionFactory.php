<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Delivery;
use App\Models\PickingSession;
use App\Models\StorageZone;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PickingSession>
 */
class PickingSessionFactory extends Factory
{
    protected $model = PickingSession::class;

    public function definition(): array
    {
        $debut = fake()->dateTimeBetween('-30 days', '-1 hours');

        return [
            'company_id' => Company::factory(),
            'delivery_id' => Delivery::factory(),
            'preparateur_id' => User::factory(),
            'zone_principale_id' => StorageZone::factory(),
            'debut' => $debut,
            'fin' => (clone $debut)->modify('+'.fake()->numberBetween(5, 40).' minutes'),
            'nombre_lignes' => fake()->numberBetween(1, 20),
            'nombre_unites' => fake()->randomFloat(2, 1, 200),
        ];
    }
}
