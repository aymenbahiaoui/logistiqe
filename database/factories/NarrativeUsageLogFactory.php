<?php

namespace Database\Factories;

use App\Models\NarrativeUsageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NarrativeUsageLog>
 */
class NarrativeUsageLogFactory extends Factory
{
    protected $model = NarrativeUsageLog::class;

    public function definition(): array
    {
        return [
            'agent' => 'executif',
            'modele' => 'claude-sonnet-5',
            'tokens_entree' => fake()->numberBetween(50, 300),
            'tokens_sortie' => fake()->numberBetween(20, 150),
            'cout_estime_centimes' => null,
            'succes' => true,
        ];
    }
}
