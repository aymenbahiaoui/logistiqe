<?php

namespace Tests\Unit\Services\Forecasting;

use App\Services\Forecasting\UnderperformanceDetector;
use PHPUnit\Framework\TestCase;

class UnderperformanceDetectorTest extends TestCase
{
    private UnderperformanceDetector $detector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->detector = new UnderperformanceDetector();
    }

    /**
     * The exact same 12-week series (a steady 10% drop over the most recent
     * 6 weeks vs. the 6 baseline weeks before them) must NOT trigger under
     * the documented default company thresholds (15% / 6 weeks: a 10% drop
     * isn't "significant" enough), but MUST trigger once a company
     * customizes its threshold down to 8% — proving the detector genuinely
     * reads and respects a non-default, per-company configuration rather
     * than using a hardcoded percentage.
     */
    public function test_respects_a_customized_non_default_company_threshold(): void
    {
        $serie = [...array_fill(0, 6, 100.0), ...array_fill(0, 6, 90.0)];

        $avecSeuilParDefaut = $this->detector->detecter('la gamme Alimentaire', $serie, 15.0, 6);
        $this->assertFalse($avecSeuilParDefaut->enDeclin);

        $avecSeuilPersonnalise = $this->detector->detecter('la gamme Alimentaire', $serie, 8.0, 6);
        $this->assertTrue($avecSeuilPersonnalise->enDeclin);
        $this->assertSame(6, $avecSeuilPersonnalise->dureeSemaines);
        $this->assertStringContainsString('diminuent depuis six semaines', $avecSeuilPersonnalise->explication);
    }

    public function test_insufficient_history_returns_neutral_result_not_a_false_decline(): void
    {
        $serie = array_fill(0, 5, 100.0); // fewer than 2*6 weeks required for the default threshold

        $resultat = $this->detector->detecter('ce produit', $serie, 15.0, 6);

        $this->assertFalse($resultat->enDeclin);
        $this->assertSame(0, $resultat->dureeSemaines);
    }

    public function test_a_decline_that_does_not_cover_every_recent_week_is_not_durable(): void
    {
        // 6 baseline weeks at 100, then 5 weeks at 50 (well past the 15%
        // threshold) followed by ONE week back at 100 — the most recent
        // week breaks the consecutive run, so this must not qualify as a
        // 6-week durable decline.
        $serie = [...array_fill(0, 6, 100.0), ...array_fill(0, 5, 50.0), 100.0];

        $resultat = $this->detector->detecter('ce produit', $serie, 15.0, 6);

        $this->assertFalse($resultat->enDeclin);
    }

    public function test_no_decline_returns_a_real_neutral_object_not_null(): void
    {
        $serie = array_fill(0, 12, 100.0);

        $resultat = $this->detector->detecter('ce produit', $serie, 15.0, 6);

        $this->assertFalse($resultat->enDeclin);
        $this->assertNotEmpty($resultat->explication);
    }
}
