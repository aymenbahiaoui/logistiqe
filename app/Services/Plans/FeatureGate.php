<?php

namespace App\Services\Plans;

use App\Enums\Feature;
use App\Enums\Plan;
use App\Models\Company;

/**
 * Single place App\Http\Middleware\EnsureFeatureIsAvailable and any
 * controller/service consult to know whether a company's plan includes a
 * given module (Prompt 16). Purely a read: never deletes or hides data,
 * only decides whether an action/screen is reachable right now — the
 * quantitative-limits half of Prompt 16 is App\Services\Plans\QuotaTracker.
 */
final class FeatureGate
{
    public function autorise(int $companyId, Feature $feature): bool
    {
        return $this->plan($companyId)->inclut($feature);
    }

    public function messageBlocage(int $companyId, Feature $feature): string
    {
        return sprintf(
            "%s n'est pas inclus dans votre plan %s. Passez à un plan supérieur pour y accéder.",
            $feature->label(),
            $this->plan($companyId)->label(),
        );
    }

    /**
     * All feature flags for a plan, keyed by Feature value — the exact
     * shape shared to Inertia via HandleInertiaRequests::share()'s
     * `auth.company.features`, so the frontend can grey out/hide an element
     * without ever being the sole barrier (the middleware/controller checks
     * remain the real enforcement). Takes a Plan directly (not a company id)
     * so callers that already have the company loaded — like
     * HandleInertiaRequests — don't pay for a second query.
     *
     * @return array<string, bool>
     */
    public function pourPlan(Plan $plan): array
    {
        $drapeaux = [];

        foreach (Feature::cases() as $feature) {
            $drapeaux[$feature->value] = $plan->inclut($feature);
        }

        return $drapeaux;
    }

    private function plan(int $companyId): Plan
    {
        return Company::findOrFail($companyId)->plan;
    }
}
