<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\StorageZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    protected $model = StockItem::class;

    public function definition(): array
    {
        $disponible = fake()->randomFloat(3, 0, 2000);

        return [
            'company_id' => Company::factory(),
            'product_id' => Product::factory(),
            'storage_zone_id' => StorageZone::factory(),
            'quantite_disponible' => $disponible,
            'quantite_reservee' => fake()->randomFloat(3, 0, min(50, $disponible)),
            'lot' => fake()->boolean(50) ? strtoupper(fake()->bothify('LOT-#####')) : null,
            'dlc' => fake()->boolean(30) ? fake()->dateTimeBetween('now', '+180 days') : null,
        ];
    }
}
