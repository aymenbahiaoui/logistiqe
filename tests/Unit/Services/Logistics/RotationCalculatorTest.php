<?php

namespace Tests\Unit\Services\Logistics;

use App\Services\Logistics\Confidence;
use App\Services\Logistics\RotationCalculator;
use PHPUnit\Framework\TestCase;

class RotationCalculatorTest extends TestCase
{
    private RotationCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new RotationCalculator();
    }

    public function test_empty_portfolio_returns_empty_results(): void
    {
        $this->assertSame([], $this->calculator->calculer([]));
    }

    public function test_nominal_portfolio_is_classified_a_b_c_by_cumulative_ca_share(): void
    {
        $produits = [
            'A' => ['chiffreAffaires' => 800.0, 'stockMoyen' => 100.0, 'coutMoyenUnitaire' => 2.0], // valeurStock 200
            'B' => ['chiffreAffaires' => 150.0, 'stockMoyen' => 50.0, 'coutMoyenUnitaire' => 1.0],   // valeurStock 50
            'C' => ['chiffreAffaires' => 50.0, 'stockMoyen' => 25.0, 'coutMoyenUnitaire' => 1.0],    // valeurStock 25
        ];

        $resultats = $this->calculator->calculer($produits);

        $this->assertSame('A', $resultats['A']->classeABC);
        $this->assertEqualsWithDelta(80.0, $resultats['A']->contributionCaPourcentage, 0.0001);
        $this->assertEqualsWithDelta(4.0, $resultats['A']->tauxRotation, 0.0001);
        $this->assertSame(Confidence::Elevee, $resultats['A']->confidence);

        $this->assertSame('B', $resultats['B']->classeABC);
        $this->assertEqualsWithDelta(15.0, $resultats['B']->contributionCaPourcentage, 0.0001);
        $this->assertEqualsWithDelta(3.0, $resultats['B']->tauxRotation, 0.0001);

        $this->assertSame('C', $resultats['C']->classeABC);
        $this->assertEqualsWithDelta(5.0, $resultats['C']->contributionCaPourcentage, 0.0001);
        $this->assertEqualsWithDelta(2.0, $resultats['C']->tauxRotation, 0.0001);
    }

    public function test_single_product_portfolio_is_trivially_class_a(): void
    {
        $produits = [
            'SEUL' => ['chiffreAffaires' => 10.0, 'stockMoyen' => 5.0, 'coutMoyenUnitaire' => 1.0],
        ];

        $resultats = $this->calculator->calculer($produits);

        // 100% cumulative contribution would normally fall in class C under
        // the raw 80/95 thresholds, but a single-product portfolio is
        // trivially class A.
        $this->assertSame('A', $resultats['SEUL']->classeABC);
        $this->assertEqualsWithDelta(100.0, $resultats['SEUL']->contributionCaPourcentage, 0.0001);
        $this->assertEqualsWithDelta(2.0, $resultats['SEUL']->tauxRotation, 0.0001);
    }

    public function test_all_zero_ca_portfolio_is_all_class_c_with_low_confidence(): void
    {
        $produits = [
            'P1' => ['chiffreAffaires' => 0.0, 'stockMoyen' => 10.0, 'coutMoyenUnitaire' => 1.0],
            'P2' => ['chiffreAffaires' => 0.0, 'stockMoyen' => 0.0, 'coutMoyenUnitaire' => 5.0],
        ];

        $resultats = $this->calculator->calculer($produits);

        foreach ($resultats as $resultat) {
            $this->assertSame('C', $resultat->classeABC);
            $this->assertSame(Confidence::Faible, $resultat->confidence);
            $this->assertSame(0.0, $resultat->contributionCaPourcentage);
            $this->assertStringContainsString('nul', $resultat->explication);
        }

        // Rotation can still be computed as 0 when stock value is positive...
        $this->assertSame(0.0, $resultats['P1']->tauxRotation);
        // ...but stays null (not divided by zero) when stock value is also 0.
        $this->assertNull($resultats['P2']->tauxRotation);
    }

    public function test_zero_average_stock_leaves_rotation_undefined_but_abc_still_computed(): void
    {
        $produits = [
            'X' => ['chiffreAffaires' => 800.0, 'stockMoyen' => 0.0, 'coutMoyenUnitaire' => 5.0],
            'Y' => ['chiffreAffaires' => 200.0, 'stockMoyen' => 100.0, 'coutMoyenUnitaire' => 1.0],
        ];

        $resultats = $this->calculator->calculer($produits);

        $this->assertNull($resultats['X']->tauxRotation);
        $this->assertSame('A', $resultats['X']->classeABC);
        $this->assertEqualsWithDelta(80.0, $resultats['X']->contributionCaPourcentage, 0.0001);
        $this->assertSame(Confidence::Moyenne, $resultats['X']->confidence);

        $this->assertEqualsWithDelta(2.0, $resultats['Y']->tauxRotation, 0.0001);
        $this->assertSame('C', $resultats['Y']->classeABC);
    }
}
