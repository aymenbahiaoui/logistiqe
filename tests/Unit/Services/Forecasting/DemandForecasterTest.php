<?php

namespace Tests\Unit\Services\Forecasting;

use App\Services\Forecasting\DemandForecaster;
use App\Services\Logistics\Confidence;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class DemandForecasterTest extends TestCase
{
    private DemandForecaster $forecaster;

    protected function setUp(): void
    {
        parent::setUp();

        $this->forecaster = new DemandForecaster();
    }

    /**
     * Below the 365-day threshold, no year-over-year comparison is
     * attempted at all: coefficientSaisonnalite must be exactly 1.0
     * (neutral), regardless of how the available (shorter) history looks.
     */
    public function test_seasonality_coefficient_defaults_to_one_without_a_year_of_history(): void
    {
        $dateReference = new DateTimeImmutable('2027-01-01');
        $faits = $this->serieConstante($dateReference, jours: 100, quantite: 10.0);

        $resultat = $this->forecaster->prevoir($faits, horizonJours: 30, dateReference: $dateReference);

        $this->assertSame(1.0, $resultat->coefficientSaisonnalite);
    }

    /**
     * With >= 365 days of history and a clear spike in the calendar window
     * that occurred one year before the reference date, the coefficient
     * must reflect that (be pulled meaningfully above the neutral 1.0),
     * not just default to 1.0 as in the short-history case above.
     */
    public function test_seasonality_coefficient_is_computed_from_last_years_same_period_when_available(): void
    {
        $dateReference = new DateTimeImmutable('2027-01-01');
        $faits = [];

        // 400 days of flat history at 10 units/day, except the 30-day
        // window that fell exactly one year before the horizon window
        // being forecast now, which sold 5x as much (50 units/day).
        for ($joursAvant = 1; $joursAvant <= 400; $joursAvant++) {
            $quantite = ($joursAvant >= 336 && $joursAvant <= 365) ? 50.0 : 10.0;
            $faits[] = ['date' => $dateReference->modify("-{$joursAvant} days"), 'quantite' => $quantite];
        }

        $resultat = $this->forecaster->prevoir($faits, horizonJours: 30, dateReference: $dateReference);

        $this->assertGreaterThan(2.0, $resultat->coefficientSaisonnalite);
        $this->assertLessThanOrEqual(3.0, $resultat->coefficientSaisonnalite);
        // Confidence is never claimed above Moyenne, even with 400 days of
        // clean history (see DemandForecaster docblock).
        $this->assertSame(Confidence::Moyenne, $resultat->confiance);
    }

    public function test_valeur_scales_with_horizon_and_coefficient(): void
    {
        $dateReference = new DateTimeImmutable('2027-01-01');
        $faits = $this->serieConstante($dateReference, jours: 100, quantite: 10.0);

        $resultat30 = $this->forecaster->prevoir($faits, horizonJours: 30, dateReference: $dateReference);
        $resultat60 = $this->forecaster->prevoir($faits, horizonJours: 60, dateReference: $dateReference);

        // Same underlying series and coefficient (1.0, short history): the
        // 60-day forecast must be roughly double the 30-day one.
        $this->assertEqualsWithDelta($resultat30->valeur * 2, $resultat60->valeur, 0.5);
    }

    public function test_empty_history_returns_zero_forecast_at_low_confidence(): void
    {
        $resultat = $this->forecaster->prevoir([], horizonJours: 30, dateReference: new DateTimeImmutable('2027-01-01'));

        $this->assertSame(0.0, $resultat->valeur);
        $this->assertSame(Confidence::Faible, $resultat->confiance);
        $this->assertSame(1.0, $resultat->coefficientSaisonnalite);
    }

    /**
     * @return array<array{date: DateTimeImmutable, quantite: float}>
     */
    private function serieConstante(DateTimeImmutable $dateReference, int $jours, float $quantite): array
    {
        $faits = [];

        for ($i = 1; $i <= $jours; $i++) {
            $faits[] = ['date' => $dateReference->modify("-{$i} days"), 'quantite' => $quantite];
        }

        return $faits;
    }
}
