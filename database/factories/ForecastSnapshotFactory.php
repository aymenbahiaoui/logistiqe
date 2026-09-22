<?php

namespace Database\Factories;

use App\Enums\ForecastSnapshotOrigin;
use App\Models\Company;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Services\Logistics\Confidence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ForecastSnapshot>
 */
class ForecastSnapshotFactory extends Factory
{
    protected $model = ForecastSnapshot::class;

    public function definition(): array
    {
        $genereLe = fake()->dateTimeBetween('-6 months', '-31 days');
        $horizon = fake()->randomElement([30, 60, 90]);
        $periodeDebut = $genereLe;
        $periodeFin = (clone $genereLe)->modify("+{$horizon} days");

        return [
            'company_id' => Company::factory(),
            'product_id' => Product::factory(),
            'genere_le' => $genereLe,
            'horizon_jours' => $horizon,
            'periode_debut' => $periodeDebut,
            'periode_fin' => $periodeFin,
            'quantite_prevue' => fake()->randomFloat(3, 10, 500),
            'methode' => 'moyenne_mobile_ponderee_lissage_exponentiel',
            'confiance' => fake()->randomElement(Confidence::cases())->value,
            'origine' => ForecastSnapshotOrigin::Reel->value,
            'quantite_reelle' => null,
            'ecart_pourcentage' => null,
            'evalue_le' => null,
        ];
    }

    public function evalue(): self
    {
        return $this->state(function (array $attributes) {
            $prevue = (float) $attributes['quantite_prevue'];
            $reelle = round($prevue * fake()->randomFloat(2, 0.5, 1.5), 3);
            $ecart = $prevue != 0.0 ? round((($reelle - $prevue) / $prevue) * 100, 2) : null;

            return [
                'quantite_reelle' => $reelle,
                'ecart_pourcentage' => $ecart,
                'evalue_le' => now(),
            ];
        });
    }

    public function backtest(): self
    {
        return $this->state(['origine' => ForecastSnapshotOrigin::Backtest->value]);
    }
}
