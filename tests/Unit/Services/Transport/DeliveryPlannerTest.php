<?php

namespace Tests\Unit\Services\Transport;

use App\Services\Transport\DeliveryPlanner;
use PHPUnit\Framework\TestCase;

/**
 * Pure-logic coverage for App\Services\Transport\DeliveryPlanner — no
 * database, no Eloquent, exactly like tests/Unit/Services/Achats/
 * SupplierLeadTimeEstimatorTest.php and tests/Unit/Services/Logistics/
 * RotationCalculatorTest.php: every method under test here takes and
 * returns plain arrays.
 */
class DeliveryPlannerTest extends TestCase
{
    private DeliveryPlanner $planner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->planner = new DeliveryPlanner();
    }

    /**
     * Règle métier : regroupement par Customer.zone, avec repli sur
     * Customer.ville quand zone est nul, puis sur le libellé fixe
     * 'Zone inconnue' quand les deux sont nuls (voir DeliveryPlanner's
     * docblock, interprétation #2).
     */
    public function test_groups_by_zone_falling_back_to_ville_then_to_zone_inconnue(): void
    {
        $ventes = [
            ['zone' => 'Maarif', 'ville' => 'Casablanca'],
            ['zone' => null, 'ville' => 'Rabat'],
            ['zone' => null, 'ville' => null],
            ['zone' => 'Maarif', 'ville' => 'Casablanca'],
            ['zone' => null, 'ville' => 'Rabat'],
        ];

        $groupes = $this->planner->grouperParZone($ventes);

        $this->assertSame(['Maarif', 'Rabat', 'Zone inconnue'], array_keys($groupes));
        $this->assertCount(2, $groupes['Maarif']);
        $this->assertCount(2, $groupes['Rabat']);
        $this->assertCount(1, $groupes['Zone inconnue']);
    }

    /**
     * Règle métier : une tournée visite des clients, pas des lignes de vente
     * — plusieurs ventes du même client (déjà dans la même zone) doivent
     * être fusionnées en un seul arrêt, en sommant les quantités et en
     * conservant tous les identifiants de vente.
     */
    public function test_aggregates_multiple_sales_of_the_same_customer_into_one_stop(): void
    {
        $ventes = [
            ['customerId' => 5, 'customerNom' => 'Client 5', 'ville' => 'Rabat', 'latitude' => null, 'longitude' => null, 'quantite' => 10.0, 'saleId' => 101],
            ['customerId' => 2, 'customerNom' => 'Client 2', 'ville' => 'Rabat', 'latitude' => null, 'longitude' => null, 'quantite' => 4.0, 'saleId' => 102],
            ['customerId' => 5, 'customerNom' => 'Client 5', 'ville' => 'Rabat', 'latitude' => null, 'longitude' => null, 'quantite' => 6.0, 'saleId' => 103],
        ];

        $stops = $this->planner->agregerParClient($ventes);

        // Sorted by customer id for determinism.
        $this->assertSame([2, 5], array_column($stops, 'customerId'));

        $stopClient5 = $stops[1];
        $this->assertEqualsWithDelta(16.0, $stopClient5['quantite'], 0.0001);
        $this->assertSame([101, 103], $stopClient5['saleIds']);
    }

    public function test_taux_de_remplissage_is_a_simple_percentage_of_capacity(): void
    {
        $this->assertEqualsWithDelta(60.0, $this->planner->calculerTauxRemplissage(60.0, 100.0), 0.0001);
        $this->assertEqualsWithDelta(100.0, $this->planner->calculerTauxRemplissage(150.0, 150.0), 0.0001);
        // Over capacity is still reported (>100%) rather than clamped —
        // this can only happen for a single stop exactly at capacity edge,
        // since assignerVehicules() never lets a stop overflow a vehicle.
        $this->assertEqualsWithDelta(150.0, $this->planner->calculerTauxRemplissage(150.0, 100.0), 0.0001);
    }

    public function test_taux_de_remplissage_is_zero_for_a_zero_capacity_vehicle_instead_of_dividing_by_zero(): void
    {
        $this->assertSame(0.0, $this->planner->calculerTauxRemplissage(50.0, 0.0));
    }

    /**
     * Règle métier : remplissage séquentiel ("next-fit") — le véhicule
     * courant est rempli jusqu'à ce que l'arrêt suivant dépasserait sa
     * capacité, puis le véhicule suivant démarre. Ici : stop A (60) + stop B
     * (60) ne tiennent pas ensemble dans un véhicule de capacité 100, donc B
     * démarre un second véhicule.
     */
    public function test_capacity_assignment_fills_one_vehicle_then_overflows_to_a_second(): void
    {
        $vehicules = [
            ['id' => 1, 'nom' => 'V1', 'capacite' => 100.0],
            ['id' => 2, 'nom' => 'V2', 'capacite' => 100.0],
        ];
        $stops = [
            ['customerId' => 1, 'quantite' => 60.0],
            ['customerId' => 2, 'quantite' => 60.0],
        ];

        $resultat = $this->planner->assignerVehicules($stops, $vehicules);

        $this->assertCount(2, $resultat['assignations']);
        $this->assertSame([], $resultat['nonAssignes']);

        $this->assertSame(1, $resultat['assignations'][0]['vehicle']['id']);
        $this->assertSame([1], array_column($resultat['assignations'][0]['stops'], 'customerId'));
        $this->assertEqualsWithDelta(60.0, $resultat['assignations'][0]['tauxRemplissage'], 0.0001);

        $this->assertSame(2, $resultat['assignations'][1]['vehicle']['id']);
        $this->assertSame([2], array_column($resultat['assignations'][1]['stops'], 'customerId'));
        $this->assertEqualsWithDelta(60.0, $resultat['assignations'][1]['tauxRemplissage'], 0.0001);
    }

    /**
     * Règle métier : une commande dont la demande dépasse la capacité de
     * TOUS les véhicules disponibles ne peut jamais être assignée — elle
     * doit être signalée dans `nonAssignes`, jamais silencieusement perdue,
     * et ne doit jamais faire échouer l'affectation des autres arrêts.
     */
    public function test_a_stop_exceeding_every_vehicles_capacity_is_flagged_not_dropped(): void
    {
        $vehicules = [
            ['id' => 1, 'nom' => 'V1', 'capacite' => 100.0],
            ['id' => 2, 'nom' => 'V2', 'capacite' => 100.0],
        ];
        $stops = [
            ['customerId' => 1, 'quantite' => 60.0],
            ['customerId' => 2, 'quantite' => 60.0],
            ['customerId' => 3, 'quantite' => 250.0], // exceeds every single vehicle
            ['customerId' => 4, 'quantite' => 30.0],  // would have fit in either vehicle's leftover room, but next-fit never revisits a closed vehicle
        ];

        $resultat = $this->planner->assignerVehicules($stops, $vehicules);

        $this->assertCount(2, $resultat['assignations']);
        $nonAssignesIds = array_column($resultat['nonAssignes'], 'customerId');
        $this->assertSame([3, 4], $nonAssignesIds);
    }

    public function test_no_available_vehicles_flags_every_stop_as_unassigned(): void
    {
        $resultat = $this->planner->assignerVehicules([['customerId' => 1, 'quantite' => 10.0]], []);

        $this->assertSame([], $resultat['assignations']);
        $this->assertCount(1, $resultat['nonAssignes']);
    }

    /**
     * Règle métier : quand TOUS les arrêts disposent de coordonnées, un
     * vrai plus-proche-voisin (distance haversine) est utilisé. Scénario
     * simple sur une même latitude, à des longitudes 0/1/3° : en partant du
     * premier arrêt de l'ordre stable (tri ville/nom/id), le plus proche
     * voisin non visité doit être choisi à chaque étape.
     */
    public function test_nearest_neighbor_ordering_with_known_coordinates(): void
    {
        $stops = [
            ['customerId' => 1, 'customerNom' => 'Alpha', 'ville' => 'X', 'latitude' => 0.0, 'longitude' => 0.0],
            ['customerId' => 2, 'customerNom' => 'Beta', 'ville' => 'X', 'latitude' => 0.0, 'longitude' => 3.0],
            ['customerId' => 3, 'customerNom' => 'Gamma', 'ville' => 'X', 'latitude' => 0.0, 'longitude' => 1.0],
        ];

        $ordonnes = $this->planner->ordonnerTournee($stops);

        // Stable start = Alpha (alphabetically first). Nearest unvisited to
        // Alpha (lon 0) is Gamma (lon 1), not Beta (lon 3).
        $this->assertSame(['Alpha', 'Gamma', 'Beta'], array_column($ordonnes, 'customerNom'));
    }

    /**
     * Règle métier : dès qu'UN SEUL arrêt du groupe n'a pas de coordonnées,
     * tout le groupe bascule sur le tri de repli déterministe (ville, puis
     * nom client, puis id client) — jamais un mélange arbitraire de
     * positions précises et devinées dans une même tournée.
     */
    public function test_falls_back_to_deterministic_order_when_any_stop_lacks_coordinates(): void
    {
        $stops = [
            ['customerId' => 3, 'customerNom' => 'Zed', 'ville' => 'Rabat', 'latitude' => 34.0, 'longitude' => -6.8],
            ['customerId' => 1, 'customerNom' => 'Ana', 'ville' => 'Casablanca', 'latitude' => null, 'longitude' => null],
            ['customerId' => 2, 'customerNom' => 'Bob', 'ville' => 'Casablanca', 'latitude' => 33.5, 'longitude' => -7.6],
        ];

        $ordonnes = $this->planner->ordonnerTournee($stops);

        $this->assertSame(['Ana', 'Bob', 'Zed'], array_column($ordonnes, 'customerNom'));

        // Deterministic: calling it again on the same input yields the same
        // order (no randomness).
        $ordonnesEncore = $this->planner->ordonnerTournee($stops);
        $this->assertSame($ordonnes, $ordonnesEncore);
    }

    public function test_fallback_order_is_stable_by_ville_then_nom_then_id(): void
    {
        $stops = [
            ['customerId' => 9, 'customerNom' => 'Zohra', 'ville' => 'Fès', 'latitude' => null, 'longitude' => null],
            ['customerId' => 4, 'customerNom' => 'Amine', 'ville' => 'Agadir', 'latitude' => null, 'longitude' => null],
            ['customerId' => 1, 'customerNom' => 'Amine', 'ville' => 'Agadir', 'latitude' => null, 'longitude' => null],
        ];

        $ordonnes = $this->planner->ordonnerTournee($stops);

        // Same ville + same nom -> tie-broken by customer id.
        $this->assertSame([1, 4, 9], array_column($ordonnes, 'customerId'));
    }

    public function test_ordering_a_single_or_empty_stop_list_is_a_no_op(): void
    {
        $this->assertSame([], $this->planner->ordonnerTournee([]));

        $unique = [['customerId' => 1, 'customerNom' => 'Seul', 'ville' => 'X', 'latitude' => null, 'longitude' => null]];
        $this->assertSame($unique, $this->planner->ordonnerTournee($unique));
    }
}
