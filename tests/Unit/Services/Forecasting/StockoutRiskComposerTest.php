<?php

namespace Tests\Unit\Services\Forecasting;

use App\Services\Forecasting\Results\ForecastResult;
use App\Services\Forecasting\StockoutRiskComposer;
use App\Services\Logistics\Confidence;
use App\Services\Logistics\Results\ReorderPointResult;
use App\Services\Logistics\Results\StockCoverageResult;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class StockoutRiskComposerTest extends TestCase
{
    private StockoutRiskComposer $composer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->composer = new StockoutRiskComposer();
    }

    public function test_message_matches_the_required_french_phrasing_and_date_format(): void
    {
        $couverture = new StockCoverageResult(joursDeCouverture: 45.9, confidence: Confidence::Elevee, explication: 'x');
        $pointDeCommande = new ReorderPointResult(pointDeCommande: 1700.0, stockSecurite: 200.0, confidence: Confidence::Elevee, explication: 'x');
        $prevision = new ForecastResult(90, 900.0, 'test', Confidence::Moyenne, 'x', 1.0);

        $resultat = $this->composer->composer(
            stockDisponible: 200.0,
            couverture: $couverture,
            pointDeCommande: $pointDeCommande,
            previsionDemande: $prevision,
            dateReference: new DateTimeImmutable('2026-08-31'),
        );

        $this->assertTrue($resultat->risqueDetecte);
        $this->assertSame(45, $resultat->joursAvantRupture);
        $this->assertEqualsWithDelta(1500.0, $resultat->quantiteRecommandee, 0.0001);
        $this->assertSame(
            'Risque de rupture dans 45 jours. Stock actuel insuffisant par rapport aux ventes prévisionnelles. '.
                'Commande recommandée : 1 500 unités avant le 15 octobre.',
            $resultat->explication,
        );
        // Confidence never exceeds the weakest of its three inputs.
        $this->assertSame(Confidence::Moyenne, $resultat->confidence);
    }

    public function test_no_risk_beyond_the_ninety_day_alert_horizon(): void
    {
        $couverture = new StockCoverageResult(joursDeCouverture: 120.0, confidence: Confidence::Elevee, explication: 'x');
        $pointDeCommande = new ReorderPointResult(pointDeCommande: 1000.0, stockSecurite: 100.0, confidence: Confidence::Elevee, explication: 'x');
        $prevision = new ForecastResult(90, 900.0, 'test', Confidence::Elevee, 'x', 1.0);

        $resultat = $this->composer->composer(1000.0, $couverture, $pointDeCommande, $prevision);

        $this->assertFalse($resultat->risqueDetecte);
        $this->assertNull($resultat->quantiteRecommandee);
    }

    public function test_no_risk_when_coverage_cannot_be_computed(): void
    {
        $couverture = new StockCoverageResult(joursDeCouverture: null, confidence: Confidence::Faible, explication: 'x');
        $pointDeCommande = new ReorderPointResult(pointDeCommande: 500.0, stockSecurite: 50.0, confidence: Confidence::Faible, explication: 'x');
        $prevision = new ForecastResult(90, 0.0, 'test', Confidence::Faible, 'x', 1.0);

        $resultat = $this->composer->composer(300.0, $couverture, $pointDeCommande, $prevision);

        $this->assertFalse($resultat->risqueDetecte);
        $this->assertNull($resultat->joursAvantRupture);
    }
}
