<?php

namespace Tests\Unit\Services\Logistics;

use App\Services\Logistics\Confidence;
use App\Services\Logistics\SupplierReliabilityScorer;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SupplierReliabilityScorerTest extends TestCase
{
    private SupplierReliabilityScorer $scorer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scorer = new SupplierReliabilityScorer();
    }

    private function commande(string $datePromise, ?string $dateReceptionReelle, bool $incident = false): array
    {
        return [
            'datePromise' => new DateTimeImmutable($datePromise),
            'dateReceptionReelle' => $dateReceptionReelle !== null ? new DateTimeImmutable($dateReceptionReelle) : null,
            'incident' => $incident,
        ];
    }

    public function test_brand_new_supplier_with_no_history_returns_neutral_score_with_low_confidence(): void
    {
        $result = $this->scorer->calculer([]);

        $this->assertNull($result->ecartMoyenJours);
        $this->assertNull($result->tauxRetard);
        $this->assertSame(0, $result->nombreIncidents);
        $this->assertSame(50.0, $result->score);
        $this->assertSame(Confidence::Faible, $result->confidence);
        $this->assertStringContainsString('pas encore d\'historique', $result->explication);
    }

    public function test_orders_still_in_transit_are_excluded_and_treated_as_no_history(): void
    {
        $commandes = [
            $this->commande('2026-01-01', null),
            $this->commande('2026-01-05', null),
        ];

        $result = $this->scorer->calculer($commandes);

        $this->assertNull($result->ecartMoyenJours);
        $this->assertSame(50.0, $result->score);
        $this->assertSame(Confidence::Faible, $result->confidence);
    }

    public function test_nominal_score_combines_lateness_frequency_average_delay_and_incidents(): void
    {
        $commandes = [
            $this->commande('2026-01-01', '2026-01-01'),
            $this->commande('2026-01-02', '2026-01-02'),
            $this->commande('2026-01-03', '2026-01-03'),
            $this->commande('2026-01-04', '2026-01-04'),
            $this->commande('2026-01-05', '2026-01-05'),
            $this->commande('2026-01-06', '2026-01-06'),
            $this->commande('2026-01-07', '2026-01-12'), // +5 days late
            $this->commande('2026-01-08', '2026-01-13'), // +5 days late
            $this->commande('2026-01-09', '2026-01-14'), // +5 days late
            $this->commande('2026-01-10', '2026-01-15', incident: true), // +5 days late, incident
        ];

        $result = $this->scorer->calculer($commandes);

        $this->assertEqualsWithDelta(2.0, $result->ecartMoyenJours, 0.0001); // (6*0 + 4*5) / 10
        $this->assertEqualsWithDelta(0.4, $result->tauxRetard, 0.0001);
        $this->assertSame(1, $result->nombreIncidents);
        // 100 - (0.4*40) - (min(1, 2/10)*30) - (0.1*30) = 100 - 16 - 6 - 3 = 75
        $this->assertEqualsWithDelta(75.0, $result->score, 0.0001);
        $this->assertSame(Confidence::Elevee, $result->confidence);
    }

    public function test_early_deliveries_produce_negative_average_gap_without_penalty(): void
    {
        $commandes = [
            $this->commande('2026-01-10', '2026-01-07'),
            $this->commande('2026-01-11', '2026-01-08'),
            $this->commande('2026-01-12', '2026-01-09'),
            $this->commande('2026-01-13', '2026-01-10'),
            $this->commande('2026-01-14', '2026-01-11'),
        ];

        $result = $this->scorer->calculer($commandes);

        $this->assertEqualsWithDelta(-3.0, $result->ecartMoyenJours, 0.0001);
        $this->assertEqualsWithDelta(0.0, $result->tauxRetard, 0.0001);
        $this->assertSame(100.0, $result->score);
        $this->assertSame(Confidence::Elevee, $result->confidence);
        $this->assertStringContainsString('avance', $result->explication);
    }

    public function test_average_delay_penalty_saturates_beyond_ten_days(): void
    {
        $commandes = [
            $this->commande('2026-01-01', '2026-01-21'), // +20 days
            $this->commande('2026-01-02', '2026-01-22'),
            $this->commande('2026-01-03', '2026-01-23'),
            $this->commande('2026-01-04', '2026-01-24'),
            $this->commande('2026-01-05', '2026-01-25'),
        ];

        $result = $this->scorer->calculer($commandes);

        $this->assertEqualsWithDelta(20.0, $result->ecartMoyenJours, 0.0001);
        $this->assertEqualsWithDelta(1.0, $result->tauxRetard, 0.0001);
        // 100 - (1.0*40) - (saturated 1.0*30) - 0 = 30
        $this->assertEqualsWithDelta(30.0, $result->score, 0.0001);
    }

    public function test_small_sample_size_gets_moyenne_confidence_not_elevee(): void
    {
        $commandes = [
            $this->commande('2026-01-01', '2026-01-01'),
            $this->commande('2026-01-02', '2026-01-02'),
            $this->commande('2026-01-03', '2026-01-03'),
        ];

        $result = $this->scorer->calculer($commandes);

        $this->assertSame(100.0, $result->score);
        $this->assertSame(Confidence::Moyenne, $result->confidence);
        $this->assertStringContainsString('modeste', $result->explication);
    }
}
