<?php

namespace Database\Factories;

use App\Enums\MovementType;
use App\Models\Company;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    public function definition(): array
    {
        $type = fake()->randomElement(MovementType::cases());

        $motifs = [
            MovementType::Entree->value => ['Réception commande fournisseur', 'Retour client', 'Régularisation inventaire'],
            MovementType::Sortie->value => ['Vente client', 'Livraison', 'Casse / péremption'],
            MovementType::Ajustement->value => ['Inventaire physique', 'Correction de saisie'],
            MovementType::Transfert->value => ['Transfert inter-zones', 'Réorganisation entrepôt'],
        ];

        return [
            'company_id' => Company::factory(),
            'product_id' => Product::factory(),
            'type' => $type,
            'quantite' => fake()->randomFloat(3, 1, 500),
            'motif' => fake()->randomElement($motifs[$type->value]),
            'date_mouvement' => fake()->dateTimeBetween('-6 months', 'now'),
            'source' => fake()->boolean(40) ? fake()->randomElement(['Import CSV', 'Saisie manuelle', 'Agent IA stock']) : null,
        ];
    }
}
