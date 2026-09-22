<?php

namespace Database\Factories;

use App\Enums\StorageZoneType;
use App\Models\Company;
use App\Models\StorageZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StorageZone>
 */
class StorageZoneFactory extends Factory
{
    protected $model = StorageZone::class;

    public function definition(): array
    {
        $type = fake()->randomElement(StorageZoneType::cases());

        $noms = [
            StorageZoneType::Reception->value => ['Quai de réception A', 'Zone de réception principale'],
            StorageZoneType::Picking->value => ['Zone de picking A', 'Allée de préparation B'],
            StorageZoneType::Reserve->value => ['Réserve haute A', 'Réserve palettes B'],
            StorageZoneType::Expedition->value => ['Quai d\'expédition A', 'Zone de chargement B'],
        ];

        return [
            'company_id' => Company::factory(),
            'nom' => fake()->randomElement($noms[$type->value]),
            'type' => $type,
            'priorite' => fake()->numberBetween(0, 5),
        ];
    }
}
