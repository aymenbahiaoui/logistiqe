<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    /**
     * Plausible Moroccan TPE/PME supplier / distributor names.
     */
    private const NOMS = [
        'Distrimark SARL',
        'Sopriam Distribution',
        'Atlas Fournitures',
        'Maghreb Trade Co',
        'Sahara Import Export',
        'Nord Logistique',
        'Océan Commerce',
        'Ennakhil Négoce',
        'Al Baraka Distribution',
        'Chaabi Fournitures Générales',
        'Medina Wholesale',
        'Cap Nord Trading',
    ];

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'nom' => fake()->unique()->randomElement(self::NOMS),
            'contact' => fake()->name(),
            'delai_annonce_jours' => fake()->numberBetween(2, 30),
            'conditions_paiement' => fake()->randomElement([
                '30 jours net',
                '60 jours net',
                'Comptant à la livraison',
                '50% à la commande, solde à la livraison',
                '45 jours fin de mois',
            ]),
            'actif' => true,
        ];
    }
}
