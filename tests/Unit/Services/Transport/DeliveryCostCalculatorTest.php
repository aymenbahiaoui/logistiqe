<?php

namespace Tests\Unit\Services\Transport;

use App\Services\Transport\DeliveryCostCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Coverage for the pure App\Services\Transport\DeliveryCostCalculator —
 * distance/cost estimation for one delivery's stops, and the "never
 * fabricate" rule when a GPS coordinate or the vehicle's per-km rate is
 * missing.
 */
class DeliveryCostCalculatorTest extends TestCase
{
    private DeliveryCostCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new DeliveryCostCalculator;
    }

    public function test_a_single_stop_has_zero_distance_and_zero_cost_when_a_rate_is_known(): void
    {
        $resultat = $this->calculator->calculer([
            ['latitude' => 33.5731, 'longitude' => -7.5898],
        ], 2.5);

        $this->assertSame(0.0, $resultat->distanceKm);
        $this->assertSame(0.0, $resultat->coutDh);
        $this->assertNull($resultat->raisonIndisponible);
    }

    public function test_a_single_stop_without_a_known_rate_has_a_null_cost_but_zero_distance(): void
    {
        $resultat = $this->calculator->calculer([
            ['latitude' => 33.5731, 'longitude' => -7.5898],
        ], null);

        $this->assertSame(0.0, $resultat->distanceKm);
        $this->assertNull($resultat->coutDh);
        $this->assertNotNull($resultat->raisonIndisponible);
    }

    public function test_two_stops_with_coordinates_and_a_rate_produce_a_real_distance_and_cost(): void
    {
        // Casablanca -> Rabat, roughly 80-90 km as the crow flies.
        $resultat = $this->calculator->calculer([
            ['latitude' => 33.5731, 'longitude' => -7.5898],
            ['latitude' => 34.0209, 'longitude' => -6.8416],
        ], 2.0);

        $this->assertNotNull($resultat->distanceKm);
        $this->assertGreaterThan(70.0, $resultat->distanceKm);
        $this->assertLessThan(100.0, $resultat->distanceKm);
        $this->assertEqualsWithDelta($resultat->distanceKm * 2.0, $resultat->coutDh, 0.001);
        $this->assertNull($resultat->raisonIndisponible);
    }

    public function test_a_missing_coordinate_on_any_stop_makes_the_whole_result_unavailable(): void
    {
        $resultat = $this->calculator->calculer([
            ['latitude' => 33.5731, 'longitude' => -7.5898],
            ['latitude' => null, 'longitude' => null],
        ], 2.0);

        $this->assertNull($resultat->distanceKm);
        $this->assertNull($resultat->coutDh);
        $this->assertNotNull($resultat->raisonIndisponible);
    }

    public function test_known_distance_without_a_known_rate_reports_the_distance_but_no_cost(): void
    {
        $resultat = $this->calculator->calculer([
            ['latitude' => 33.5731, 'longitude' => -7.5898],
            ['latitude' => 34.0209, 'longitude' => -6.8416],
        ], null);

        $this->assertNotNull($resultat->distanceKm);
        $this->assertNull($resultat->coutDh);
        $this->assertNotNull($resultat->raisonIndisponible);
    }

    public function test_three_stops_sum_the_distance_of_each_consecutive_leg_in_order(): void
    {
        $stops = [
            ['latitude' => 0.0, 'longitude' => 0.0],
            ['latitude' => 0.0, 'longitude' => 1.0],
            ['latitude' => 0.0, 'longitude' => 2.0],
        ];

        $resultatDeuxLegs = $this->calculator->calculer($stops, 1.0);
        $resultatUnLeg = $this->calculator->calculer(array_slice($stops, 0, 2), 1.0);

        $this->assertEqualsWithDelta($resultatUnLeg->distanceKm * 2, $resultatDeuxLegs->distanceKm, 0.01);
    }
}
