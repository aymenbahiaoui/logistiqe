<?php

namespace App\Services\Transport;

use App\Enums\DeliveryLineStatus;
use App\Enums\DeliveryStatus;
use App\Enums\StorageZoneType;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Sale;
use App\Models\StorageZone;
use App\Models\Vehicle;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * "Agent Transport, version standard" planning engine — see this feature's
 * roadmap-technique.md section for the three explicitly-deferred extensions
 * (ETA, real-time tracking, real road-network routing + real weight/volume
 * data). No paid/external mapping or geocoding service is used anywhere in
 * this class: route ordering is either pure-PHP haversine math or a
 * deterministic fallback sort.
 *
 * ## Documented interpretations (no dedicated schema support exists for any of these)
 *
 * 1. "Commandes à livrer" pool: `Sale` rows with a non-null `customer_id`
 *    that are NOT YET referenced by any `DeliveryLine.sale_id`. There is no
 *    "needs delivery" flag anywhere in the schema (see
 *    database/migrations/*_create_sales_table.php) — a sale becomes "planned"
 *    the moment a DeliveryLine is created for it, and stays in the pool
 *    forever otherwise. `$dateLivraison` passed to planifier() is NOT a pool
 *    filter (Sale has no target-delivery-date column to filter on) — it is
 *    purely the value stamped onto the `Delivery.date_livraison` column
 *    being created.
 * 2. Grouping key: `Customer.zone`, falling back to `Customer.ville` when
 *    `zone` is null, falling back to the literal 'Zone inconnue' when both
 *    are null (should not happen in practice since `ville` is typically
 *    populated, but avoids ever silently dropping a stop).
 * 3. Capacity proxy: since neither `Product` nor `Sale` carries any
 *    weight/volume master data, the summed `Sale.quantite` of a stop's
 *    pooled sales is used as the sole capacity-consuming figure, compared
 *    directly against `Vehicle.capacite` (unitless in this version — both
 *    sides are just "quantité"). This is a deliberate simplification for a
 *    "version standard" without WMS-grade data; see this class's
 *    `calculerTauxRemplissage()` — the single, isolated method to replace
 *    once real per-product weight/volume exists (documented as an extension
 *    point in docs/roadmap-technique.md).
 * 4. Vehicle availability: ALL of the company's `Vehicle` rows are treated
 *    as available for every zone group of every planning run — there is no
 *    per-day reservation/schedule table, so the same vehicle can legitimately
 *    end up assigned to more than one zone cluster on the same day. Also a
 *    documented simplification (see roadmap).
 * 5. Bin packing is "next-fit", not an optimizer: stops are processed in the
 *    order they were aggregated (stable, by customer id) and packed into the
 *    current vehicle until the next stop would overflow it, at which point
 *    the next vehicle (by id) starts. A stop that alone exceeds every
 *    vehicle's capacity can never be assigned and is reported in
 *    `nonAssignes` — never silently dropped, never split across vehicles.
 *
 * ## No new Alert generator for capacity overflow (deliberate scope decision)
 *
 * `nonAssignes` (capacity overflow) is surfaced directly and immediately —
 * a flash message right after planifier() runs, PLUS the affected sales
 * staying visibly in the "pool" section of /livraisons (see
 * DeliveryController's docblock) on every subsequent page load, until
 * they're actually planned. A dedicated App\Services\Alerts generator would
 * duplicate that same signal into the alerts journal for no real added
 * value at this scope, so this task deliberately does NOT add one — kept
 * out per the mission's explicit "keep scope tight" allowance. Revisit only
 * if a future need emerges for overflow to be visible from the alerts
 * journal itself (e.g. a company that never revisits /livraisons).
 */
class DeliveryPlanner
{
    private const RAYON_TERRE_KM = 6371.0;

    /**
     * Full orchestration for one company/day: builds the pool, groups by
     * zone, assigns vehicles respecting capacity, orders each resulting
     * route, and persists every `Delivery`/`DeliveryLine` in one
     * transaction. Stops that couldn't be assigned to any vehicle are
     * reported but never persisted (there is no vehicle/delivery to attach
     * them to).
     *
     * @return array{
     *     zones: array<string, list<array{vehicle: array, stops: list<array>, quantiteTotale: float, tauxRemplissage: float, delivery: Delivery}>>,
     *     nonAssignes: list<array>,
     * }
     */
    public function planifier(int $companyId, DateTimeInterface $dateLivraison): array
    {
        $ventes = $this->poolACharger($companyId);

        $vehicules = Vehicle::where('company_id', $companyId)->orderBy('id')->get()
            ->map(fn (Vehicle $v) => ['id' => $v->id, 'nom' => $v->nom, 'capacite' => (float) $v->capacite])
            ->all();

        $zoneExpedition = StorageZone::where('company_id', $companyId)
            ->where('type', StorageZoneType::Expedition)
            ->orderBy('id')
            ->first();

        $ventesParZone = $this->grouperParZone($ventes);

        $zonesResultat = [];
        $nonAssignesTotal = [];

        DB::transaction(function () use ($ventesParZone, $vehicules, $companyId, $dateLivraison, $zoneExpedition, &$zonesResultat, &$nonAssignesTotal) {
            foreach ($ventesParZone as $zoneLabel => $ventesDeZone) {
                $stops = $this->agregerParClient($ventesDeZone);
                $assignation = $this->assignerVehicules($stops, $vehicules);

                foreach ($assignation['nonAssignes'] as $stop) {
                    $nonAssignesTotal[] = $stop + ['zone' => $zoneLabel];
                }

                $groupesPersistes = [];
                foreach ($assignation['assignations'] as $groupe) {
                    $stopsOrdonnes = $this->ordonnerTournee($groupe['stops']);

                    $delivery = Delivery::create([
                        'company_id' => $companyId,
                        'vehicle_id' => $groupe['vehicle']['id'],
                        'storage_zone_id' => $zoneExpedition?->id,
                        'date_livraison' => $dateLivraison->format('Y-m-d'),
                        'ordre_tournee' => null,
                        'statut' => DeliveryStatus::Planifiee,
                    ]);

                    $ordre = 1;
                    foreach ($stopsOrdonnes as $stop) {
                        foreach ($stop['saleIds'] as $saleId) {
                            DeliveryLine::create([
                                'company_id' => $companyId,
                                'delivery_id' => $delivery->id,
                                'customer_id' => $stop['customerId'],
                                'sale_id' => $saleId,
                                'ordre' => $ordre,
                                'statut' => DeliveryLineStatus::EnAttente,
                            ]);
                        }
                        $ordre++;
                    }

                    $groupesPersistes[] = [
                        'vehicle' => $groupe['vehicle'],
                        'stops' => $stopsOrdonnes,
                        'quantiteTotale' => $groupe['quantiteTotale'],
                        'tauxRemplissage' => $groupe['tauxRemplissage'],
                        'delivery' => $delivery,
                    ];
                }

                if ($groupesPersistes !== []) {
                    $zonesResultat[$zoneLabel] = $groupesPersistes;
                }
            }
        });

        return [
            'zones' => $zonesResultat,
            'nonAssignes' => $nonAssignesTotal,
        ];
    }

    /**
     * "Commandes à livrer" pool for a company, mapped to the plain `vente`
     * array shape consumed by the pure grouping/aggregation methods below —
     * see interpretation #1 in this class's docblock.
     *
     * @return list<array{customerId: int, customerNom: string, zone: ?string, ville: ?string, latitude: ?float, longitude: ?float, quantite: float, saleId: int}>
     */
    public function poolACharger(int $companyId): array
    {
        return Sale::where('company_id', $companyId)
            ->whereNotNull('customer_id')
            ->whereDoesntHave('deliveryLines')
            ->with('customer')
            ->get()
            ->filter(fn (Sale $vente) => $vente->customer !== null)
            ->map(fn (Sale $vente) => [
                'customerId' => $vente->customer->id,
                'customerNom' => $vente->customer->nom,
                'zone' => $vente->customer->zone,
                'ville' => $vente->customer->ville,
                'latitude' => $vente->customer->latitude !== null ? (float) $vente->customer->latitude : null,
                'longitude' => $vente->customer->longitude !== null ? (float) $vente->customer->longitude : null,
                'quantite' => (float) $vente->quantite,
                'saleId' => $vente->id,
            ])
            ->values()
            ->all();
    }

    /**
     * Pure grouping by `Customer.zone`, falling back to `Customer.ville`
     * then to 'Zone inconnue' — see interpretation #2 in this class's
     * docblock. Order of zone keys follows first appearance, for
     * determinism.
     *
     * @param  list<array{zone: ?string, ville: ?string}>  $ventes
     * @return array<string, list<array>>
     */
    public function grouperParZone(array $ventes): array
    {
        $groupes = [];

        foreach ($ventes as $vente) {
            $label = $vente['zone'] ?: ($vente['ville'] ?: 'Zone inconnue');
            $groupes[$label][] = $vente;
        }

        return $groupes;
    }

    /**
     * Pure aggregation of a flat list of `vente` entries (already narrowed
     * to a single zone) into one "stop" per distinct customer — a real
     * tournée visits customer locations, not individual sale lines. Sorted
     * by customer id for a stable, deterministic input order to the
     * downstream bin-packing and ordering steps.
     *
     * @param  list<array>  $ventes
     * @return list<array{customerId: int, customerNom: string, ville: ?string, latitude: ?float, longitude: ?float, quantite: float, saleIds: list<int>}>
     */
    public function agregerParClient(array $ventes): array
    {
        $parClient = [];

        foreach ($ventes as $vente) {
            $id = $vente['customerId'];

            if (! isset($parClient[$id])) {
                $parClient[$id] = [
                    'customerId' => $id,
                    'customerNom' => $vente['customerNom'],
                    'ville' => $vente['ville'],
                    'latitude' => $vente['latitude'],
                    'longitude' => $vente['longitude'],
                    'quantite' => 0.0,
                    'saleIds' => [],
                ];
            }

            $parClient[$id]['quantite'] += $vente['quantite'];
            $parClient[$id]['saleIds'][] = $vente['saleId'];
        }

        ksort($parClient);

        return array_values($parClient);
    }

    /**
     * Pure capacity-proxy taux de remplissage — see interpretation #3 in
     * this class's docblock. Isolated on purpose: the single method to swap
     * once real per-product weight/volume data exists.
     */
    public function calculerTauxRemplissage(float $quantiteTotale, float $capacite): float
    {
        if ($capacite <= 0.0) {
            return 0.0;
        }

        return ($quantiteTotale / $capacite) * 100.0;
    }

    /**
     * Pure next-fit bin packing of already zone-grouped stops into the given
     * vehicles, respecting `capacite` — see interpretations #4/#5 in this
     * class's docblock. Vehicles are consumed in the order given (by id);
     * once a vehicle is "closed" (the next stop would overflow it) the
     * planner never returns to it, even if a smaller later stop would have
     * fit — a deliberate "version standard" simplification, not a bin-
     * packing optimizer.
     *
     * @param  list<array{quantite: float}>  $stops
     * @param  list<array{id: int, nom: string, capacite: float}>  $vehicules
     * @return array{assignations: list<array{vehicle: array, stops: list<array>, quantiteTotale: float, tauxRemplissage: float}>, nonAssignes: list<array>}
     */
    public function assignerVehicules(array $stops, array $vehicules): array
    {
        if ($vehicules === []) {
            return ['assignations' => [], 'nonAssignes' => $stops];
        }

        $nombreVehicules = count($vehicules);
        $assignations = [];
        $nonAssignes = [];

        $indexVehicule = 0;
        $stopsCourant = [];
        $quantiteCourante = 0.0;

        $clorePave = function () use (&$assignations, &$vehicules, &$indexVehicule, &$stopsCourant, &$quantiteCourante): void {
            if ($stopsCourant !== []) {
                $assignations[] = [
                    'vehicle' => $vehicules[$indexVehicule],
                    'stops' => $stopsCourant,
                    'quantiteTotale' => $quantiteCourante,
                    'tauxRemplissage' => $this->calculerTauxRemplissage($quantiteCourante, $vehicules[$indexVehicule]['capacite']),
                ];
            }
        };

        foreach ($stops as $stop) {
            $place = false;

            // Next-fit: try the current vehicle, then advance forward
            // (never back) through the fleet until one has room. A vehicle
            // already "closed" (stops moved past it) is never revisited —
            // see interpretation #5 in this class's docblock.
            while ($indexVehicule < $nombreVehicules) {
                $capacite = $vehicules[$indexVehicule]['capacite'];

                if ($quantiteCourante + $stop['quantite'] <= $capacite) {
                    $stopsCourant[] = $stop;
                    $quantiteCourante += $stop['quantite'];
                    $place = true;

                    break;
                }

                if ($stopsCourant === []) {
                    // Current vehicle is empty and still too small for this
                    // single stop: it can never take it, so move on to the
                    // next vehicle without recording an empty assignation.
                    $indexVehicule++;

                    continue;
                }

                // Current vehicle has room used by earlier stops: close it
                // as-is and start a fresh (empty) vehicle for this stop.
                $clorePave();
                $indexVehicule++;
                $stopsCourant = [];
                $quantiteCourante = 0.0;
            }

            if (! $place) {
                // Exhausted the fleet: flagged, never silently dropped.
                $nonAssignes[] = $stop;
            }
        }

        $clorePave();

        return ['assignations' => $assignations, 'nonAssignes' => $nonAssignes];
    }

    /**
     * Pure route ordering for one vehicle's assigned stops.
     *
     * - When EVERY stop carries both `latitude`/`longitude`, a real
     *   nearest-neighbor heuristic (haversine straight-line distance) is
     *   used: start from the first stop in the stable fallback order (no
     *   depot coordinates exist anywhere in the schema — see
     *   `App\Models\StorageZone`, which has no lat/long column — so the
     *   starting point is necessarily arbitrary but deterministic), then
     *   repeatedly move to the nearest unvisited stop.
     * - Otherwise (the common case — most demo customers have no
     *   coordinates), an "all or nothing" deterministic fallback is used:
     *   mixing precise and arbitrary positions in one route would itself be
     *   arbitrary, so ANY missing coordinate in the group falls back for the
     *   WHOLE group, sorted by `ville` then `customerNom` then `customerId`
     *   for stability.
     *
     * @param  list<array{customerId: int, customerNom: string, ville: ?string, latitude: ?float, longitude: ?float}>  $stops
     * @return list<array>
     */
    public function ordonnerTournee(array $stops): array
    {
        if (count($stops) <= 1) {
            return $stops;
        }

        $toutesCoordonnees = array_reduce(
            $stops,
            fn (bool $acc, array $s) => $acc && $s['latitude'] !== null && $s['longitude'] !== null,
            true,
        );

        $ordreStable = $stops;
        usort($ordreStable, fn (array $a, array $b) => [$a['ville'] ?? '', $a['customerNom'], $a['customerId']]
            <=> [$b['ville'] ?? '', $b['customerNom'], $b['customerId']]);

        if (! $toutesCoordonnees) {
            return $ordreStable;
        }

        return $this->ordreNearestNeighbor($ordreStable);
    }

    /**
     * @param  list<array>  $stopsOrdreInitial
     * @return list<array>
     */
    private function ordreNearestNeighbor(array $stopsOrdreInitial): array
    {
        $restants = $stopsOrdreInitial;
        $courant = array_shift($restants);
        $ordonnes = [$courant];

        while ($restants !== []) {
            $meilleurIndex = null;
            $meilleureDistance = null;

            foreach ($restants as $index => $candidat) {
                $distance = $this->distanceHaversine(
                    (float) $courant['latitude'],
                    (float) $courant['longitude'],
                    (float) $candidat['latitude'],
                    (float) $candidat['longitude'],
                );

                if ($meilleureDistance === null || $distance < $meilleureDistance) {
                    $meilleureDistance = $distance;
                    $meilleurIndex = $index;
                }
            }

            $courant = $restants[$meilleurIndex];
            $ordonnes[] = $courant;
            unset($restants[$meilleurIndex]);
            $restants = array_values($restants);
        }

        return $ordonnes;
    }

    /**
     * Haversine great-circle distance in kilometers between two lat/long
     * points — pure PHP math, zero external HTTP calls, zero paid mapping
     * dependency.
     */
    private function distanceHaversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::RAYON_TERRE_KM * $c;
    }
}
