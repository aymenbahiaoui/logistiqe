<?php

namespace Database\Factories;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    protected $model = Alert::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'type' => fake()->randomElement(['stock_bas', 'peremption_proche', 'livraison_retardee', 'commande_en_retard']),
            'agent_emetteur' => fake()->randomElement(['Agent Stock', 'Agent Transport', 'Agent Achats', 'Agent Prévision']),
            'niveau' => fake()->randomElement(AlertLevel::cases()),
            'titre' => fake()->randomElement([
                'Risque de rupture de stock',
                'Produit proche de la péremption',
                'Livraison en retard',
                'Commande fournisseur en retard',
            ]),
            'explication' => fake()->sentence(15),
            'action_recommandee' => fake()->boolean(70) ? fake()->sentence(10) : null,
            'echeance' => fake()->boolean(50) ? fake()->dateTimeBetween('now', '+15 days') : null,
            'statut' => AlertStatus::Ouverte,
        ];
    }
}
