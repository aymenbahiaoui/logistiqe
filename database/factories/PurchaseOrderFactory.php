<?php

namespace Database\Factories;

use App\Enums\PurchaseOrderStatus;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    protected $model = PurchaseOrder::class;

    public function definition(): array
    {
        $dateCommande = fake()->dateTimeBetween('-3 months', 'now');
        $statut = fake()->randomElement(PurchaseOrderStatus::cases());

        $datePromise = (clone $dateCommande)->modify('+'.fake()->numberBetween(3, 21).' days');
        $dateReceptionReelle = in_array($statut, [PurchaseOrderStatus::Recue, PurchaseOrderStatus::PartiellementRecue], true)
            ? (clone $datePromise)->modify(fake()->randomElement(['-2 days', '+0 days', '+3 days', '+7 days']))
            : null;

        return [
            'company_id' => Company::factory(),
            'supplier_id' => Supplier::factory(),
            'date_commande' => $dateCommande,
            'date_promise' => $datePromise,
            'date_reception_reelle' => $dateReceptionReelle,
            'statut' => $statut,
        ];
    }
}
