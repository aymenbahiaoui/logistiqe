<?php

namespace Tests\Unit\Services\Commercial;

use App\Services\Commercial\AbsorptionAnalyzer;
use PHPUnit\Framework\TestCase;

/**
 * Coverage for the pure App\Services\Commercial\AbsorptionAnalyzer (Phase 2
 * §5) — whether a scope's decline shows up as growth among its siblings.
 */
class AbsorptionAnalyzerTest extends TestCase
{
    private AbsorptionAnalyzer $analyzer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analyzer = new AbsorptionAnalyzer;
    }

    public function test_no_decline_at_all_is_never_absorbed(): void
    {
        $resultat = $this->analyzer->analyser(50.0, 100.0, 50.0);

        $this->assertFalse($resultat->absorbee);
        $this->assertNull($resultat->pourcentage);
    }

    public function test_a_decline_with_no_sibling_growth_is_never_absorbed(): void
    {
        $resultat = $this->analyzer->analyser(-100.0, 0.0, 50.0);

        $this->assertFalse($resultat->absorbee);
        $this->assertNull($resultat->pourcentage);
    }

    public function test_a_decline_fully_offset_by_sibling_growth_is_absorbed_at_100_percent(): void
    {
        $resultat = $this->analyzer->analyser(-100.0, 150.0, 50.0);

        $this->assertTrue($resultat->absorbee);
        $this->assertEqualsWithDelta(100.0, $resultat->pourcentage, 0.01);
    }

    public function test_a_decline_partially_offset_below_the_threshold_is_not_flagged_as_absorbed(): void
    {
        $resultat = $this->analyzer->analyser(-100.0, 20.0, 50.0);

        $this->assertFalse($resultat->absorbee);
        $this->assertEqualsWithDelta(20.0, $resultat->pourcentage, 0.01);
    }

    public function test_a_decline_offset_exactly_at_the_threshold_is_absorbed(): void
    {
        $resultat = $this->analyzer->analyser(-100.0, 50.0, 50.0);

        $this->assertTrue($resultat->absorbee);
        $this->assertEqualsWithDelta(50.0, $resultat->pourcentage, 0.01);
    }
}
