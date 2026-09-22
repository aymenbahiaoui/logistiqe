<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    private const NOMS = ['Camion 01', 'Camion 02', 'Fourgon 03', 'Fourgon 04', 'Camionnette 05', 'Poids Lourd 06'];

    private const TYPES = ['Camion', 'Fourgon', 'Camionnette', 'Poids lourd'];

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'nom' => fake()->unique()->randomElement(self::NOMS),
            'capacite' => fake()->randomFloat(3, 500, 12000),
            'type' => fake()->randomElement(self::TYPES),
        ];
    }
}
