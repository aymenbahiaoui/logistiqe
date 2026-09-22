<?php

namespace Database\Factories;

use App\Enums\SalesTargetScope;
use App\Models\Company;
use App\Models\SalesTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesTarget>
 */
class SalesTargetFactory extends Factory
{
    protected $model = SalesTarget::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'periode' => now()->startOfMonth()->toDateString(),
            'portee' => SalesTargetScope::Global->value,
            'portee_reference' => 'global',
            'product_id' => null,
            'quantite_cible' => fake()->randomFloat(3, 100, 2000),
            'montant_cible_dh' => fake()->randomFloat(2, 10000, 200000),
            'auteur_id' => null,
        ];
    }

    public function pourProduit(int $productId): self
    {
        return $this->state([
            'portee' => SalesTargetScope::Produit->value,
            'portee_reference' => (string) $productId,
            'product_id' => $productId,
        ]);
    }

    public function pourGamme(string $gamme): self
    {
        return $this->state([
            'portee' => SalesTargetScope::Gamme->value,
            'portee_reference' => $gamme,
            'product_id' => null,
        ]);
    }
}
