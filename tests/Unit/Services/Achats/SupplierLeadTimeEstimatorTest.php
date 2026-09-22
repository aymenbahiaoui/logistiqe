<?php

namespace Tests\Unit\Services\Achats;

use App\Services\Achats\SupplierLeadTimeEstimator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SupplierLeadTimeEstimatorTest extends TestCase
{
    private SupplierLeadTimeEstimator $estimator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->estimator = new SupplierLeadTimeEstimator();
    }

    private function commande(string $dateCommande, ?string $dateReceptionReelle): array
    {
        return [
            'dateCommande' => new DateTimeImmutable($dateCommande),
            'dateReceptionReelle' => $dateReceptionReelle !== null ? new DateTimeImmutable($dateReceptionReelle) : null,
        ];
    }

    /**
     * Règle métier : sous le seuil d'échantillon fiable (5 commandes
     * complétées), aucun délai constaté n'est retenu (null) — l'appelant
     * doit se rabattre sur le délai annoncé du fournisseur.
     */
    public function test_returns_null_below_the_reliable_sample_threshold(): void
    {
        $commandes = [
            $this->commande('2026-01-01', '2026-01-08'),
            $this->commande('2026-01-02', '2026-01-09'),
            $this->commande('2026-01-03', '2026-01-10'),
            $this->commande('2026-01-04', null), // en transit : exclue du comptage
        ];

        $this->assertNull($this->estimator->estimer($commandes));
    }

    /**
     * Règle métier : au seuil ou au-dessus, le délai réellement constaté est
     * la moyenne (en jours) entre date_commande et date_reception_reelle sur
     * les commandes complétées uniquement — les commandes encore en transit
     * (dateReceptionReelle null) sont ignorées.
     */
    public function test_averages_actual_days_from_commande_to_reception_across_completed_orders(): void
    {
        $commandes = [
            $this->commande('2026-01-01', '2026-01-08'), // 7 jours
            $this->commande('2026-01-01', '2026-01-11'), // 10 jours
            $this->commande('2026-01-01', '2026-01-08'), // 7 jours
            $this->commande('2026-01-01', '2026-01-11'), // 10 jours
            $this->commande('2026-01-01', '2026-01-09'), // 8 jours
            $this->commande('2026-01-01', null), // en transit : ignorée
        ];

        // (7 + 10 + 7 + 10 + 8) / 5 = 8.4
        $this->assertEqualsWithDelta(8.4, $this->estimator->estimer($commandes), 0.0001);
    }

    public function test_returns_null_for_an_empty_history(): void
    {
        $this->assertNull($this->estimator->estimer([]));
    }
}
