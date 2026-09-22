<?php

namespace Tests\Unit\Services\Forecasting;

use App\Services\Forecasting\EcartAnalyzer;
use App\Services\Logistics\Confidence;
use PHPUnit\Framework\TestCase;

class EcartAnalyzerTest extends TestCase
{
    private EcartAnalyzer $analyzer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->analyzer = new EcartAnalyzer();
    }

    public function test_computes_signed_percentages_against_both_comparison_points(): void
    {
        $resultat = $this->analyzer->analyser(realise: 120.0, prevu: 100.0, realiseAnneePrecedente: 150.0);

        $this->assertEqualsWithDelta(20.0, $resultat->ecartVsPrevisionPourcentage, 0.0001);
        $this->assertEqualsWithDelta(-20.0, $resultat->ecartVsAnneePrecedentePourcentage, 0.0001);
        $this->assertSame(Confidence::Elevee, $resultat->confiance);
    }

    public function test_both_percentages_are_null_when_no_comparison_point_is_available(): void
    {
        $resultat = $this->analyzer->analyser(realise: 120.0, prevu: null, realiseAnneePrecedente: null);

        $this->assertNull($resultat->ecartVsPrevisionPourcentage);
        $this->assertNull($resultat->ecartVsAnneePrecedentePourcentage);
        $this->assertSame(Confidence::Faible, $resultat->confiance);
        $this->assertNotEmpty($resultat->explication);
        $this->assertStringContainsString('Aucune prévision antérieure évaluée', $resultat->explication);
    }

    /**
     * A snapshot CAN legitimately have quantite_prevue = 0 (a real prediction
     * of zero demand) — this must not be conflated with "no prevision at all
     * exists for this period" (the previous test): the two cases are
     * distinguishable in the explication, even though the numeric field is
     * null in both (a division by zero is never silently attempted).
     */
    public function test_zero_prevision_is_distinguished_from_no_prevision_at_all(): void
    {
        $resultat = $this->analyzer->analyser(realise: 50.0, prevu: 0.0, realiseAnneePrecedente: 0.0);

        $this->assertNull($resultat->ecartVsPrevisionPourcentage);
        $this->assertNull($resultat->ecartVsAnneePrecedentePourcentage);
        $this->assertStringContainsString('0 unité', $resultat->explication);
        $this->assertStringNotContainsString('Aucune prévision antérieure évaluée', $resultat->explication);
    }

    public function test_confiance_is_moyenne_with_exactly_one_comparison_point(): void
    {
        $resultat = $this->analyzer->analyser(realise: 120.0, prevu: 100.0, realiseAnneePrecedente: null);

        $this->assertSame(Confidence::Moyenne, $resultat->confiance);
    }

    public function test_fiabilite_returns_a_null_mape_and_faible_confidence_with_no_evaluations(): void
    {
        $resultat = $this->analyzer->fiabilite([]);

        $this->assertNull($resultat->mape);
        $this->assertNull($resultat->biais);
        $this->assertSame(0, $resultat->nombreEvaluations);
        $this->assertSame(Confidence::Faible, $resultat->confiance);
        $this->assertNotEmpty($resultat->explication);
    }

    public function test_fiabilite_stays_faible_below_the_minimum_sample_size_even_when_errors_are_small(): void
    {
        // Only 3 evaluations (< SEUIL_EVALUATIONS_MINIMUM = 5), all tiny
        // errors: not enough data to trust the measurement either way.
        $resultat = $this->analyzer->fiabilite([1.0, -2.0, 0.5]);

        $this->assertSame(3, $resultat->nombreEvaluations);
        $this->assertSame(Confidence::Faible, $resultat->confiance);
    }

    public function test_fiabilite_is_elevee_with_enough_samples_and_a_low_mape(): void
    {
        $ecarts = [5.0, -5.0, 10.0, -10.0, 5.0, -5.0];

        $resultat = $this->analyzer->fiabilite($ecarts);

        $this->assertEqualsWithDelta(6.6666, $resultat->mape, 0.001);
        $this->assertEqualsWithDelta(0.0, $resultat->biais, 0.001);
        $this->assertSame(Confidence::Elevee, $resultat->confiance);
    }

    public function test_fiabilite_is_faible_with_enough_samples_but_a_high_mape(): void
    {
        $ecarts = [80.0, -90.0, 70.0, -85.0, 95.0, -75.0];

        $resultat = $this->analyzer->fiabilite($ecarts);

        $this->assertGreaterThan(50.0, $resultat->mape);
        $this->assertSame(Confidence::Faible, $resultat->confiance);
    }

    /**
     * biais captures systematic UNDER-forecasting (realized consistently
     * above prevision, i.e. positive signed ecarts) as a signed, non-zero
     * average, distinct from mape which discards the sign.
     */
    public function test_biais_is_signed_and_distinct_from_mape(): void
    {
        $ecarts = [20.0, 25.0, 15.0, 30.0, 20.0];

        $resultat = $this->analyzer->fiabilite($ecarts);

        $this->assertEqualsWithDelta(22.0, $resultat->mape, 0.001);
        $this->assertEqualsWithDelta(22.0, $resultat->biais, 0.001);
        $this->assertGreaterThan(0, $resultat->biais);
    }
}
