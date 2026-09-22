<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * Gammes plausibles pour un distributeur TPE/PME marocain (alimentaire,
     * hygiène, quincaillerie...).
     */
    private const GAMMES = ['Alimentaire', 'Hygiène', 'Quincaillerie', 'Boissons', 'Entretien'];

    private const MARQUES = [
        'Alimentaire' => ['Lesieur', 'Aicha', 'Dari Couspate', 'Cosumar', 'Chourouk', 'Marrakech Foods'],
        'Hygiène' => ['Rahma', 'Tide', 'Denia', 'Nedal'],
        'Quincaillerie' => ['Sultan Outillage', 'Atlas Metal', 'Ferro Maroc'],
        'Boissons' => ['Centrale Danone', 'Sidi Ali', 'Oulmès', 'Hawai'],
        'Entretien' => ['Ajax', 'Bref', 'Skip'],
    ];

    private const DESIGNATIONS = [
        'Alimentaire' => ['Huile de table 1L', 'Farine complète 1kg', 'Pâtes alimentaires 500g', 'Sucre en poudre 2kg', 'Couscous moyen 1kg', 'Concentré de tomate 400g', 'Thé vert 500g', 'Café moulu 250g', 'Biscuits sablés 300g', 'Lait entier UHT 1L'],
        'Hygiène' => ['Savon de toilette 150g', 'Détergent liquide 1L', 'Shampooing 400ml', 'Dentifrice 100ml', 'Papier hygiénique x6', 'Couches bébé taille 4', 'Gel douche 500ml'],
        'Quincaillerie' => ['Vis à bois 4x40 (boîte)', 'Marteau menuisier', 'Ruban adhésif large', 'Ampoule LED 9W', 'Câble électrique 2.5mm (rouleau)', 'Cadenas laiton 40mm', 'Peinture acrylique 5L'],
        'Boissons' => ['Eau minérale 1.5L', 'Jus d\'orange 1L', 'Boisson gazeuse 33cl', 'Yaourt à boire 1L'],
        'Entretien' => ['Eau de javel 1L', 'Poudre à récurer 500g', 'Liquide vaisselle 750ml', 'Serpillière microfibre'],
    ];

    private const UNITES = ['unité', 'kg', 'L', 'boîte', 'carton'];

    public function definition(): array
    {
        $gamme = fake()->randomElement(self::GAMMES);
        $marque = fake()->randomElement(self::MARQUES[$gamme]);
        $designation = fake()->randomElement(self::DESIGNATIONS[$gamme]);
        $prixAchat = fake()->randomFloat(2, 5, 400);
        $prixVente = round($prixAchat * fake()->randomFloat(2, 1.15, 1.6), 2);
        $perissable = in_array($gamme, ['Alimentaire', 'Boissons'], true) && fake()->boolean(40);

        return [
            'company_id' => Company::factory(),
            'reference' => strtoupper(fake()->unique()->bothify('REF-####??')),
            'designation' => $designation,
            'gamme' => $gamme,
            'marque' => $marque,
            'unite' => fake()->randomElement(self::UNITES),
            'prix_achat' => $prixAchat,
            'prix_vente' => $prixVente,
            'supplier_id' => null,
            'actif' => fake()->boolean(90),
            'perissable' => $perissable,
            'duree_vie_jours' => $perissable ? fake()->randomElement([7, 15, 30, 60, 90, 180]) : null,
        ];
    }
}
