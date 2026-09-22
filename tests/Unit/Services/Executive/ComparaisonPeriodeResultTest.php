<?php

namespace Tests\Unit\Services\Executive;

use App\Services\Executive\Results\ComparaisonPeriodeResult;
use PHPUnit\Framework\TestCase;

class ComparaisonPeriodeResultTest extends TestCase
{
    public function test_hausse_is_reported_when_the_value_increased_beyond_the_stable_band(): void
    {
        $comparaison = ComparaisonPeriodeResult::comparer(120.0, 100.0);

        $this->assertSame('hausse', $comparaison->sens);
        $this->assertEqualsWithDelta(20.0, $comparaison->variationPourcentage, 0.0001);
        $this->assertSame(100.0, $comparaison->valeurPrecedente);
    }

    public function test_baisse_is_reported_when_the_value_decreased_beyond_the_stable_band(): void
    {
        $comparaison = ComparaisonPeriodeResult::comparer(80.0, 100.0);

        $this->assertSame('baisse', $comparaison->sens);
        $this->assertEqualsWithDelta(-20.0, $comparaison->variationPourcentage, 0.0001);
    }

    public function test_stable_is_reported_within_the_one_percent_band(): void
    {
        $comparaison = ComparaisonPeriodeResult::comparer(100.5, 100.0);

        $this->assertSame('stable', $comparaison->sens);
    }

    public function test_indisponible_when_there_is_no_historical_value_to_compare_against(): void
    {
        $comparaison = ComparaisonPeriodeResult::comparer(42.0, null);

        $this->assertSame('indisponible', $comparaison->sens);
        $this->assertNull($comparaison->valeurPrecedente);
        $this->assertNull($comparaison->variationPourcentage);
        $this->assertSame(42.0, $comparaison->valeur);
    }

    public function test_both_values_at_zero_is_stable_not_a_division_error(): void
    {
        $comparaison = ComparaisonPeriodeResult::comparer(0.0, 0.0);

        $this->assertSame('stable', $comparaison->sens);
        $this->assertSame(0.0, $comparaison->variationPourcentage);
    }

    public function test_previous_value_zero_and_current_positive_is_a_full_hausse(): void
    {
        $comparaison = ComparaisonPeriodeResult::comparer(50.0, 0.0);

        $this->assertSame('hausse', $comparaison->sens);
        $this->assertEqualsWithDelta(100.0, $comparaison->variationPourcentage, 0.0001);
    }
}
