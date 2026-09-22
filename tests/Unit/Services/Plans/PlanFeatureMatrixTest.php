<?php

namespace Tests\Unit\Services\Plans;

use App\Enums\Feature;
use App\Enums\Plan;
use PHPUnit\Framework\TestCase;

class PlanFeatureMatrixTest extends TestCase
{
    public function test_essential_includes_no_gated_feature(): void
    {
        foreach (Feature::cases() as $feature) {
            $this->assertFalse(Plan::Essential->inclut($feature), "Essential should not include {$feature->value}.");
        }
    }

    public function test_business_includes_exactly_the_business_tier_features(): void
    {
        $attendues = [
            Feature::Dlc,
            Feature::Achats,
            Feature::Entrepot,
            Feature::Transport,
            Feature::PrevisionsAvancees,
            Feature::RecommandationsIa,
        ];

        foreach ($attendues as $feature) {
            $this->assertTrue(Plan::Business->inclut($feature), "Business should include {$feature->value}.");
        }

        $this->assertFalse(Plan::Business->inclut(Feature::Integrations));
        $this->assertFalse(Plan::Business->inclut(Feature::Automatisations));
        $this->assertFalse(Plan::Business->inclut(Feature::AgentsAvances));
    }

    public function test_advanced_includes_every_feature(): void
    {
        foreach (Feature::cases() as $feature) {
            $this->assertTrue(Plan::Advanced->inclut($feature), "Advanced should include {$feature->value}.");
        }
    }

    public function test_quantitative_limits_increase_with_tier_and_advanced_is_unlimited(): void
    {
        $this->assertSame(200, Plan::Essential->limiteProduits());
        $this->assertSame(2000, Plan::Business->limiteProduits());
        $this->assertNull(Plan::Advanced->limiteProduits());

        $this->assertSame(5, Plan::Essential->limiteImportsParMois());
        $this->assertSame(30, Plan::Business->limiteImportsParMois());
        $this->assertNull(Plan::Advanced->limiteImportsParMois());

        $this->assertSame(0, Plan::Essential->limiteAppelsIaParMois());
        $this->assertSame(500, Plan::Business->limiteAppelsIaParMois());
        $this->assertNull(Plan::Advanced->limiteAppelsIaParMois());
    }
}
