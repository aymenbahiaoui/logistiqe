<?php

namespace App\Services\Commercial;

use App\Services\Commercial\Results\ClientEnRupture;
use App\Services\Commercial\Results\CustomerChurnResult;
use DateTimeImmutable;

/**
 * Business plan §5's "relance clients" action needs a NOMINATIVE list of
 * customers who used to buy a scope regularly and have stopped — this class
 * computes exactly that from plain purchase-history facts (pure PHP, no
 * Eloquent; the caller queries `sales` and shapes the input).
 *
 * A customer only counts as "en rupture" once they have an established
 * purchase RHYTHM (at least SEUIL_ACHATS_MINIMUM past purchases of this
 * scope, giving a meaningful average interval between purchases) AND their
 * time since their last purchase clears both a relative bar (a multiple of
 * their own usual interval — a customer who buys every 5 days going quiet
 * for 12 days is not "en rupture", one going quiet for 40 days is) and an
 * absolute floor (SEUIL_JOURS_MINIMUM — a highly frequent buyer going quiet
 * for merely twice their tiny interval shouldn't fire off a hair-trigger
 * alert on a handful of days).
 */
final class CustomerChurnDetector
{
    private const SEUIL_ACHATS_MINIMUM = 3;

    private const MULTIPLICATEUR_RUPTURE = 2.0;

    private const SEUIL_JOURS_MINIMUM = 30;

    /**
     * @param  array<int, array{customerId: int, customerNom: string, achats: list<array{date: DateTimeImmutable, montant: float}>}>  $historiqueParClient
     */
    public function detecter(array $historiqueParClient, DateTimeImmutable $dateReference): CustomerChurnResult
    {
        $clients = [];

        foreach ($historiqueParClient as $entree) {
            $client = $this->evaluerClient($entree, $dateReference);

            if ($client !== null) {
                $clients[] = $client;
            }
        }

        // Most estimated lost revenue first — the caller (CommercialActionRecommender)
        // typically only needs the headline names/count, but a caller that
        // does show the list benefits from the most material names first.
        usort($clients, static fn (ClientEnRupture $a, ClientEnRupture $b): int => $b->volumePerduEstimeDh <=> $a->volumePerduEstimeDh);

        $volumeTotal = array_sum(array_map(static fn (ClientEnRupture $c): float => $c->volumePerduEstimeDh, $clients));

        return new CustomerChurnResult($clients, $volumeTotal);
    }

    /**
     * @param  array{customerId: int, customerNom: string, achats: list<array{date: DateTimeImmutable, montant: float}>}  $entree
     */
    private function evaluerClient(array $entree, DateTimeImmutable $dateReference): ?ClientEnRupture
    {
        $achats = $entree['achats'];

        if (count($achats) < self::SEUIL_ACHATS_MINIMUM) {
            return null;
        }

        usort($achats, static fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        $intervalles = [];
        for ($i = 1, $n = count($achats); $i < $n; $i++) {
            $intervalles[] = (int) $achats[$i - 1]['date']->diff($achats[$i]['date'])->days;
        }
        $frequenceHabituelle = array_sum($intervalles) / count($intervalles);

        if ($frequenceHabituelle <= 0.0) {
            return null;
        }

        $dernierAchat = $achats[count($achats) - 1];
        $joursDepuis = (int) $dernierAchat['date']->diff($dateReference)->days;

        $seuilRupture = max(self::SEUIL_JOURS_MINIMUM, $frequenceHabituelle * self::MULTIPLICATEUR_RUPTURE);

        if ($joursDepuis < $seuilRupture) {
            return null;
        }

        $montantMoyenAchat = array_sum(array_map(static fn (array $a): float => $a['montant'], $achats)) / count($achats);
        $cyclesManques = max(1, (int) floor($joursDepuis / $frequenceHabituelle));
        $volumePerdu = $cyclesManques * $montantMoyenAchat;

        return new ClientEnRupture(
            customerId: $entree['customerId'],
            customerNom: $entree['customerNom'],
            dateDernierAchat: $dernierAchat['date'],
            joursDepuisDernierAchat: $joursDepuis,
            frequenceHabituelleJours: $frequenceHabituelle,
            volumePerduEstimeDh: $volumePerdu,
        );
    }
}
