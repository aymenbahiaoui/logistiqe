<?php

namespace Tests\Unit\Services\Logistics;

use App\Services\Logistics\Confidence;
use App\Services\Logistics\ReorderPointCalculator;
use App\Services\Logistics\Results\SalesVelocityResult;
use App\Services\Logistics\Results\SupplierReliabilityResult;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ReorderPointCalculatorTest extends TestCase
{
    private DateTimeImmutable $today;

    private ReorderPointCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->today = new DateTimeImmutable('2026-01-31');
        $this->calculator = new ReorderPointCalculator();
    }

    private function velocity(float $vitesseRetenue, Confidence $confidence): SalesVelocityResult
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

    private function fiabilite(?float $score, Confidence $confidence): SupplierReliabilityResult
    {
        return new SupplierReliabilityResult(
            ecartMoyenJours: 0.0,
            tauxRetard: 0.0,
            nombreIncidents: 0,
            score: $score,
            confidence: $confidence,
            explication: 'test',
        );
    }

    /**
     * 30 days of history, 15 most-recent days at 12.0/day and 15 older days
     * at 8.0/day — mean 10.0, population standard deviation exactly 2.0.
     *
     * @return array<array{date: DateTimeImmutable, quantite: float}>
     */
    private function historiqueAvecEcartTypeConnu(): array
    {
        $faits = [];
        for ($i = 0; $i < 30; $i++) {
            $quantite = $i < 15 ? 12.0 : 8.0; // i = days ago; 0..14 = 15 most recent days
            $faits[] = ['date' => $this->today->modify("-{$i} days"), 'quantite' => $quantite];
        }

        return $faits;
    }

    public function test_nominal_reorder_point_uses_statistical_safety_stock(): void
    {
        $vitesse = $this->velocity(10.0, Confidence::Elevee);
        $fiabilite = $this->fiabilite(90.0, Confidence::Elevee);

        $result = $this->calculator->calculer(
            $vitesse,
            $this->historiqueAvecEcartTypeConnu(),
            delaiFournisseurJours: 4,
            fiabilite: $fiabilite,
            dateReference: $this->today,
        );

        // baseSecurite = Z(1.65) * stddev(2.0) * sqrt(4) = 6.6
        // facteurFiabilite = 2 - 90/100 = 1.1
        // stockSecurite = 6.6 * 1.1 = 7.26
        // pointDeCommande = 10*4 + 7.26 = 47.26
        $this->assertEqualsWithDelta(7.26, $result->stockSecurite, 0.001);
        $this->assertEqualsWithDelta(47.26, $result->pointDeCommande, 0.001);
        $this->assertSame(Confidence::Elevee, $result->confidence);
    }

    public function test_degraded_mode_when_sales_history_is_too_short_uses_flat_safety_stock(): void
    {
        $vitesse = $this->velocity(5.0, Confidence::Faible);
        $fiabilite = $this->fiabilite(90.0, Confidence::Elevee);

        $historiqueCourt = [
            ['date' => $this->today->modify('-9 days'), 'quantite' => 5.0],
            ['date' => $this->today, 'quantite' => 5.0],
        ];

        $result = $this->calculator->calculer(
            $vitesse,
            $historiqueCourt,
            delaiFournisseurJours: 3,
            fiabilite: $fiabilite,
            dateReference: $this->today,
        );

        // Only the sales-history side is degraded here -> 6 flat days.
        $this->assertEqualsWithDelta(30.0, $result->stockSecurite, 0.0001); // 6 * 5.0
        $this->assertEqualsWithDelta(45.0, $result->pointDeCommande, 0.0001); // 5*3 + 30
        $this->assertSame(Confidence::Faible, $result->confidence);
        $this->assertStringContainsString('historique de ventes est trop court', $result->explication);
    }

    public function test_degraded_mode_when_supplier_has_no_reliability_history(): void
    {
        $vitesse = $this->velocity(4.0, Confidence::Elevee);
        $fiabiliteSansHistorique = $this->fiabilite(null, Confidence::Faible);

        $faits = [];
        for ($i = 0; $i < 40; $i++) {
            $faits[] = ['date' => $this->today->modify("-{$i} days"), 'quantite' => 4.0];
        }

        $result = $this->calculator->calculer(
            $vitesse,
            $faits,
            delaiFournisseurJours: 5,
            fiabilite: $fiabiliteSansHistorique,
            dateReference: $this->today,
        );

        // Only the supplier side is degraded here -> 5 flat days.
        $this->assertEqualsWithDelta(20.0, $result->stockSecurite, 0.0001); // 5 * 4.0
        $this->assertEqualsWithDelta(40.0, $result->pointDeCommande, 0.0001); // 4*5 + 20
        $this->assertSame(Confidence::Faible, $result->confidence);
        $this->assertStringContainsString('fournisseur n\'a pas encore d\'historique', $result->explication);
    }

    public function test_both_sales_history_and_supplier_history_missing_uses_widest_flat_safety_stock(): void
    {
        $vitesse = $this->velocity(2.0, Confidence::Faible);
        $fiabiliteSansHistorique = $this->fiabilite(null, Confidence::Faible);

        $result = $this->calculator->calculer(
            $vitesse,
            [['date' => $this->today, 'quantite' => 2.0]],
            delaiFournisseurJours: 2,
            fiabilite: $fiabiliteSansHistorique,
            dateReference: $this->today,
        );

        $this->assertEqualsWithDelta(14.0, $result->stockSecurite, 0.0001); // 7 * 2.0
        $this->assertSame(Confidence::Faible, $result->confidence);
    }

    public function test_zero_velocity_limits_reorder_point_to_safety_stock_only(): void
    {
        $vitesse = $this->velocity(0.0, Confidence::Faible);
        $fiabilite = $this->fiabilite(90.0, Confidence::Elevee);

        $result = $this->calculator->calculer(
            $vitesse,
            [['date' => $this->today, 'quantite' => 0.0]],
            delaiFournisseurJours: 5,
            fiabilite: $fiabilite,
            dateReference: $this->today,
        );

        $this->assertSame(0.0, $result->stockSecurite);
        $this->assertSame(0.0, $result->pointDeCommande);
        $this->assertStringContainsString('Aucune consommation', $result->explication);
    }

    public function test_zero_lead_time_limits_reorder_point_to_safety_stock(): void
    {
        $vitesse = $this->velocity(10.0, Confidence::Elevee);
        $fiabilite = $this->fiabilite(90.0, Confidence::Elevee);

        $result = $this->calculator->calculer(
            $vitesse,
            $this->historiqueAvecEcartTypeConnu(),
            delaiFournisseurJours: 0,
            fiabilite: $fiabilite,
            dateReference: $this->today,
        );

        // sqrt(0) makes the statistical safety stock 0 too, and the
        // velocity*delai term vanishes: no division by zero, just an
        // explicit, meaningful zero result.
        $this->assertSame(0.0, $result->stockSecurite);
        $this->assertSame(0.0, $result->pointDeCommande);
        $this->assertStringContainsString('délai fournisseur est nul', $result->explication);
    }

    public function test_confidence_is_the_weakest_of_velocity_and_supplier_reliability(): void
    {
        $vitesse = $this->velocity(10.0, Confidence::Moyenne);
        $fiabilite = $this->fiabilite(90.0, Confidence::Elevee);

        $result = $this->calculator->calculer(
            $vitesse,
            $this->historiqueAvecEcartTypeConnu(),
            delaiFournisseurJours: 4,
            fiabilite: $fiabilite,
            dateReference: $this->today,
        );

        $this->assertSame(Confidence::Moyenne, $result->confidence);
    }
}
