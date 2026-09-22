<?php

namespace Tests\Unit\Services\Logistics;

use App\Services\Logistics\Confidence;
use App\Services\Logistics\Results\SalesVelocityResult;
use App\Services\Logistics\StockCoverageCalculator;
use PHPUnit\Framework\TestCase;

class StockCoverageCalculatorTest extends TestCase
{
    private StockCoverageCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new StockCoverageCalculator();
    }

    private function velocity(float $vitesseRetenue, Confidence $confidence = Confidence::Elevee): SalesVelocityResult
    {
        return new SalesVelocityResult(
            perDay7: $vitesseRetenue,
            perDay30: $vitesseRetenue,
            perDay90: $vitesseRetenue,
            vitesseRetenue: $vitesseRetenue,
            confidence: $confidence,
            explication: 'test',
        );
    }

    public function test_nominal_coverage_divides_stock_by_retained_velocity(): void
    {
        $result = $this->calculator->calculer(100.0, $this->velocity(5.0, Confidence::Elevee));

        $this->assertEqualsWithDelta(20.0, $result->joursDeCouverture, 0.0001);
        $this->assertSame(Confidence::Elevee, $result->confidence);
    }

    public function test_zero_stock_returns_explicit_zero_coverage_not_null(): void
    {
        $result = $this->calculator->calculer(0.0, $this->velocity(5.0, Confidence::Elevee));

        $this->assertSame(0.0, $result->joursDeCouverture);
        $this->assertNotNull($result->joursDeCouverture);
        $this->assertStringContainsString('rupture', $result->explication);
        // Stock-out is a real, computable answer: confidence is inherited
        // as-is from the velocity input, not forced down.
        $this->assertSame(Confidence::Elevee, $result->confidence);
    }

    public function test_negative_stock_is_defensively_treated_as_stock_out(): void
    {
        $result = $this->calculator->calculer(-5.0, $this->velocity(5.0, Confidence::Elevee));

        $this->assertSame(0.0, $result->joursDeCouverture);
    }

    public function test_zero_velocity_with_positive_stock_returns_null_coverage_not_infinite(): void
    {
        $result = $this->calculator->calculer(50.0, $this->velocity(0.0, Confidence::Moyenne));

        $this->assertNull($result->joursDeCouverture);
        $this->assertSame(Confidence::Faible, $result->confidence);
        $this->assertStringContainsString('aucune vente récente', $result->explication);
    }

    public function test_confidence_is_never_upgraded_beyond_the_velocity_input(): void
    {
        $resultFaible = $this->calculator->calculer(30.0, $this->velocity(2.0, Confidence::Faible));
        $this->assertSame(Confidence::Faible, $resultFaible->confidence);

        $resultMoyenne = $this->calculator->calculer(30.0, $this->velocity(2.0, Confidence::Moyenne));
        $this->assertSame(Confidence::Moyenne, $resultMoyenne->confidence);
    }
}
