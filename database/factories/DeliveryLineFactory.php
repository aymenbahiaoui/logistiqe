<?php

namespace Database\Factories;

use App\Enums\DeliveryLineStatus;
use App\Models\Company;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryLine>
 */
class DeliveryLineFactory extends Factory
{
    protected $model = DeliveryLine::class;

    public function definition(): array
    {
        $statut = fake()->randomElement(DeliveryLineStatus::cases());

        return [
            'company_id' => Company::factory(),
            'delivery_id' => Delivery::factory(),
            'customer_id' => null,
            'sale_id' => null,
            'ordre' => fake()->numberBetween(1, 10),
            'statut' => $statut,
            'motif' => $statut->motifRequis() ? fake()->sentence() : null,
        ];
    }
}
