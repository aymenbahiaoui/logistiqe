<?php

namespace Database\Factories;

use App\Enums\Plan;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            // Business rather than random (Prompt 16): Business includes
            // every route-gated module (dlc/achats/entrepot/transport — see
            // Plan::fonctionnalites()), so the many existing tests written
            // before plan-gating existed, which never pin a plan and expect
            // every module's routes to be reachable, keep passing
            // deterministically. Tests that specifically exercise plan-tier
            // behavior (see tests/Unit/Services/Plans, tests/Feature/Plans)
            // always override this explicitly.
            'plan' => Plan::Business->value,
        ];
    }
}
