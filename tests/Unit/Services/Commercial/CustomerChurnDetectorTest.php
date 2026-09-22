<?php

namespace Tests\Unit\Services\Commercial;

use App\Services\Commercial\CustomerChurnDetector;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class CustomerChurnDetectorTest extends TestCase
{
    private CustomerChurnDetector $detector;

    private DateTimeImmutable $dateReference;

    protected function setUp(): void
    {
        parent::setUp();

        $this->detector = new CustomerChurnDetector();
        $this->dateReference = new DateTimeImmutable('2026-09-21');
    }

    private function achatsEspaces(array $joursAvant, float $montant = 500.0): array
    {
        return array_map(fn (int $jours) => [
            'date' => $this->dateReference->modify("-{$jours} days"),
            'montant' => $montant,
        ], $joursAvant);
    }

    public function test_a_customer_with_a_regular_rhythm_gone_quiet_is_correctly_identified(): void
    {
        // Purchases every ~20 days, last one 60 days ago (>> max(30, 20*2)=40).
        $historique = [
            [
                'customerId' => 42,
                'customerNom' => 'Épicerie Al Amal',
                'achats' => $this->achatsEspaces([160, 140, 120, 100, 80, 60]),
            ],
        ];

        $resultat = $this->detector->detecter($historique, $this->dateReference);

        $this->assertFalse($resultat->estVide());
        $this->assertCount(1, $resultat->clients);
        $client = $resultat->clients[0];
        $this->assertSame(42, $client->customerId);
        $this->assertSame('Épicerie Al Amal', $client->customerNom);
        $this->assertSame(60, $client->joursDepuisDernierAchat);
        $this->assertEqualsWithDelta(20.0, $client->frequenceHabituelleJours, 0.01);
        $this->assertGreaterThan(0.0, $client->volumePerduEstimeDh);
    }

    public function test_a_customer_still_within_their_normal_rhythm_is_not_flagged(): void
    {
        $historique = [
            [
                'customerId' => 7,
                'customerNom' => 'Client régulier',
                // Every ~20 days, last one only 15 days ago — still on pace.
                'achats' => $this->achatsEspaces([95, 75, 55, 35, 15]),
            ],
        ];

        $resultat = $this->detector->detecter($historique, $this->dateReference);

        $this->assertTrue($resultat->estVide());
    }

    public function test_a_customer_with_too_few_purchases_is_never_flagged_regardless_of_gap(): void
    {
        $historique = [
            [
                'customerId' => 9,
                'customerNom' => 'Nouveau client',
                // Only 2 purchases, huge gap — no established rhythm to judge against.
                'achats' => $this->achatsEspaces([200, 5]),
            ],
        ];

        $resultat = $this->detector->detecter($historique, $this->dateReference);

        $this->assertTrue($resultat->estVide());
    }

    public function test_multiple_churned_customers_are_sorted_by_estimated_lost_volume_descending(): void
    {
        $historique = [
            [
                'customerId' => 1,
                'customerNom' => 'Petit client',
                'achats' => $this->achatsEspaces([160, 140, 120, 100, 80, 60], montant: 100.0),
            ],
            [
                'customerId' => 2,
                'customerNom' => 'Gros client',
                'achats' => $this->achatsEspaces([160, 140, 120, 100, 80, 60], montant: 5000.0),
            ],
        ];

        $resultat = $this->detector->detecter($historique, $this->dateReference);

        $this->assertCount(2, $resultat->clients);
        $this->assertSame('Gros client', $resultat->clients[0]->customerNom);
        $this->assertSame('Petit client', $resultat->clients[1]->customerNom);
        $this->assertEqualsWithDelta(
            $resultat->clients[0]->volumePerduEstimeDh + $resultat->clients[1]->volumePerduEstimeDh,
            $resultat->volumeTotalPerduEstimeDh,
            0.01,
        );
    }
}
