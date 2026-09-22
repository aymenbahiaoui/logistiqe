<?php

namespace Database\Factories;

use App\Enums\DataImportStatus;
use App\Models\Company;
use App\Models\DataImport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DataImport>
 */
class DataImportFactory extends Factory
{
    protected $model = DataImport::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => User::factory(),
            'fichier' => fake()->word().'.csv',
            'type' => fake()->randomElement(['produits', 'ventes', 'stock', 'clients']),
            'mapping_colonnes' => [
                'colonne_1' => 'reference',
                'colonne_2' => 'designation',
            ],
            'lignes_ok' => fake()->numberBetween(0, 500),
            'lignes_ko' => fake()->numberBetween(0, 20),
            'statut' => fake()->randomElement(DataImportStatus::cases()),
        ];
    }
}
