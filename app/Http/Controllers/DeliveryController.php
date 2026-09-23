<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryLineStatus;
use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Vehicle;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Services\Transport\DeliveryCostService;
use App\Services\Transport\DeliveryLineTracker;
use App\Services\Transport\DeliveryPlanner;
use App\Services\Transport\Exceptions\MotifRequisException;
use App\Services\Transport\RouteOrderManager;
use App\Support\DureeFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Livraisons" screen — /livraisons. Wires the existing mock
 * resources/js/components/logistics-dashboard/pages/DeliveriesPage.jsx (see
 * docs/frontend-inventory.md) into a real standalone Inertia page
 * (resources/js/Pages/Livraisons.jsx), using the real `Delivery` /
 * `DeliveryLine` models.
 *
 * The mock's `route` field ("Casablanca → Tanger") assumes an origin/
 * destination-city shape that doesn't exist on the real schema: a
 * `Delivery` only has a `storage_zone_id` (its origin/depot) and a list of
 * `DeliveryLine`s, each pointing at a `Customer` (which DOES carry a real
 * `ville`). Rather than fabricate a destination city, `route` is built from
 * genuinely available data: the storage zone's name as the origin, and
 * either the single distinct destination city among the delivery's lines,
 * or a count when there is more than one — never an invented single city.
 *
 * `statusColor`/`status` reuse DeliveriesPage.jsx's existing color-key
 * convention (blue/violet/amber/emerald/red), mapped from the real
 * `DeliveryStatus` enum (planifiee/en_cours/livree/annulee) rather than the
 * mock's free-text statuses.
 *
 * ## "Agent Transport, version standard" — planning + tracking, extended in place
 *
 * A later task added real planning (App\Services\Transport\DeliveryPlanner)
 * and per-stop tracking (App\Services\Transport\DeliveryLineTracker) on top
 * of what was previously a read-only screen. Decision: extend THIS
 * controller/URL family (`/livraisons/...`) rather than introduce a
 * dedicated planning controller — same precedent as AchatController growing
 * its own lifecycle actions in place rather than splitting reads/writes
 * across two controllers for the same underlying model. The only dedicated
 * NEW route is the print-friendly "feuille de route" (a genuinely different
 * concern — see feuilleDeRoute() below and resources/js/Pages/
 * FeuilleDeRoute.jsx).
 *
 * The "pool" of not-yet-planned sales (see DeliveryPlanner's docblock for
 * the exact interpretation) is always shown grouped by zone on this page:
 * a sale that DeliveryPlanner::planifier() couldn't assign to any vehicle
 * (capacity exceeded) simply has no DeliveryLine created for it, so it
 * naturally reappears in this same pool on the next page load — this is
 * how "flag, don't silently drop" overflow is surfaced across requests,
 * rather than a one-off flash message that disappears after a reload.
 */
class DeliveryController extends Controller
{
    public function index(Request $request, DeliveryCostService $costService): Response
    {
        $companyId = $request->user()->company_id;
        $company = $request->user()->company;

        $livraisons = Delivery::where('company_id', $companyId)
            ->with(['vehicle', 'storageZone', 'lines' => fn ($q) => $q->orderBy('ordre'), 'lines.customer', 'lines.sale', 'pickingSessions' => fn ($q) => $q->orderByDesc('debut')])
            ->orderByDesc('date_livraison')
            ->get();

        $planner = app(DeliveryPlanner::class);
        $poolParZone = $planner->grouperParZone($planner->poolACharger($companyId));

        return Inertia::render('Livraisons', [
            'deliveryStats' => $this->buildStats($livraisons),
            'deliveriesFull' => $livraisons->map(fn (Delivery $d) => $this->present($d))->values()->all(),
            'tournees' => $livraisons->map(fn (Delivery $d) => $this->presentTournee($d, $costService))->values()->all(),
            'vehicules' => Vehicle::where('company_id', $companyId)->orderBy('nom')->get(['id', 'nom', 'capacite'])
                ->map(fn (Vehicle $v) => ['id' => $v->id, 'nom' => $v->nom, 'capacite' => (float) $v->capacite])
                ->values()->all(),
            'poolParZone' => collect($poolParZone)->map(fn ($ventes, $zone) => [
                'zone' => $zone,
                'nombreCommandes' => count($ventes),
                'quantiteTotale' => array_sum(array_column($ventes, 'quantite')),
            ])->values()->all(),
            'aujourdhui' => now()->toDateString(),
            'deliveryLineStatusLabels' => $this->lineStatusLabels(),
            // Deferred: scans every delivery of the rolling window to
            // allocate cost per zone (see App\Services\Transport\
            // DeliveryCostService::parZone) — same convention as
            // StorageZoneController's recommandationsReimplantation.
            'coutParZone' => Inertia::defer(fn () => $costService->parZone($company)),
        ]);
    }

    /**
     * Runs App\Services\Transport\DeliveryPlanner for the requesting
     * company/date. Persists whatever could be assigned; anything left over
     * simply stays in the pool (see class docblock) — the flash message
     * below is only an immediate summary, not the only place the overflow
     * is surfaced.
     */
    public function planifier(Request $request, DeliveryPlanner $planner): RedirectResponse
    {
        $donnees = $request->validate([
            'date_livraison' => ['required', 'date'],
        ], [
            'date_livraison.required' => 'La date de livraison est obligatoire.',
            'date_livraison.date' => 'La date de livraison est invalide.',
        ]);

        $companyId = $request->user()->company_id;
        $resultat = $planner->planifier($companyId, new \DateTimeImmutable($donnees['date_livraison']));

        $nombreTournees = collect($resultat['zones'])->flatten(1)->count();
        $nombreArrets = collect($resultat['zones'])->flatten(1)->sum(fn ($g) => count($g['stops']));
        $nombreNonAssignes = count($resultat['nonAssignes']);

        if ($nombreTournees === 0) {
            return back()->with('error', $nombreNonAssignes > 0
                ? "Aucune tournée n'a pu être créée : {$nombreNonAssignes} commande(s) en attente dépassent la capacité de tous les véhicules disponibles."
                : "Aucune commande en attente de livraison à planifier.");
        }

        $message = "{$nombreTournees} tournée(s) planifiée(s) ({$nombreArrets} arrêt(s)).";
        if ($nombreNonAssignes > 0) {
            $message .= " {$nombreNonAssignes} commande(s) restent non assignées faute de capacité disponible et resteront dans le pool.";
        }

        return back()->with('success', $message);
    }

    /**
     * Marks one `DeliveryLine` as livrée / non livrée / reportée. A single
     * endpoint (rather than three) keeps the route list short — the target
     * status is part of the payload, exactly like AchatController's
     * `recevoir` action folds several outcomes (complete/partial/incident)
     * into one call.
     */
    public function marquerLigne(Request $request, DeliveryLine $deliveryLine, DeliveryLineTracker $tracker): RedirectResponse
    {
        $donnees = $request->validate([
            'statut' => ['required', 'string', 'in:livree,non_livree,reportee'],
            'motif' => ['nullable', 'string', 'max:500'],
        ], [
            'statut.required' => 'Le statut est obligatoire.',
            'statut.in' => 'Le statut est invalide.',
            'motif.max' => 'Le motif ne peut pas dépasser 500 caractères.',
        ]);

        $statut = DeliveryLineStatus::from($donnees['statut']);

        try {
            $tracker->marquer($deliveryLine, $statut, $donnees['motif'] ?? null);
        } catch (MotifRequisException $e) {
            return back()->withErrors(['motif' => $e->getMessage()]);
        }

        return back()->with('success', 'Statut de la ligne mis à jour.');
    }

    /**
     * Manual route-order override ("monter"/"descendre") — see
     * resources/js/Pages/Livraisons.jsx's docblock for why this simple
     * up/down control was chosen over a drag-and-drop component (none
     * exists anywhere in this frontend — see docs/frontend-inventory.md).
     * Swaps `ordre` with the previous/next sibling `DeliveryLine` of the
     * SAME `Delivery`, ordered by (`ordre`, `id`) for a stable sequence even
     * when several lines share one `ordre` (multiple sales for the same
     * customer stop — see DeliveryPlanner::agregerParClient()).
     */
    public function monter(Request $request, DeliveryLine $deliveryLine, RouteOrderManager $routeOrderManager): RedirectResponse
    {
        $routeOrderManager->move($deliveryLine, -1);

        return back();
    }

    public function descendre(Request $request, DeliveryLine $deliveryLine, RouteOrderManager $routeOrderManager): RedirectResponse
    {
        $routeOrderManager->move($deliveryLine, 1);

        return back();
    }

    /**
     * Print-friendly "feuille de route" for one vehicle/day — see
     * resources/js/Pages/FeuilleDeRoute.jsx.
     */
    public function feuilleDeRoute(Request $request, Delivery $delivery, DeliveryCostService $costService): Response
    {
        $delivery->load(['vehicle', 'storageZone', 'lines' => fn ($q) => $q->orderBy('ordre'), 'lines.customer', 'lines.sale', 'pickingSessions']);

        return Inertia::render('FeuilleDeRoute', [
            'tournee' => $this->presentTournee($delivery, $costService),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildStats(\Illuminate\Support\Collection $livraisons): array
    {
        $enCours = $livraisons->where('statut', DeliveryStatus::EnCours)->count();

        $aujourdhui = now()->toDateString();
        $livreesAujourdhui = $livraisons
            ->where('statut', DeliveryStatus::Livree)
            ->filter(fn (Delivery $d): bool => $d->date_livraison?->toDateString() === $aujourdhui)
            ->count();

        $enRetard = $livraisons
            ->filter(fn (Delivery $d): bool => in_array($d->statut, [DeliveryStatus::Planifiee, DeliveryStatus::EnCours], true)
                && $d->date_livraison !== null
                && $d->date_livraison->toDateString() < $aujourdhui)
            ->count();

        $total = $livraisons->count();
        $livrees = $livraisons->where('statut', DeliveryStatus::Livree)->count();
        $tauxReussite = $total > 0 ? ($livrees / $total) * 100.0 : 0.0;

        return [
            [
                'key' => 'inProgress',
                'label' => 'Livraisons en cours',
                'value' => (string) $enCours,
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'statut « en cours »',
                'icon' => 'Truck',
                'color' => 'blue',
            ],
            [
                'key' => 'today',
                'label' => "Livrées aujourd'hui",
                'value' => (string) $livreesAujourdhui,
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => "livraisons terminées aujourd'hui",
                'icon' => 'PackageCheck',
                'color' => 'emerald',
            ],
            [
                'key' => 'delayed',
                'label' => 'En retard',
                'value' => (string) $enRetard,
                'change' => '—',
                'changeDirection' => $enRetard > 0 ? 'up' : 'down',
                'changeGood' => $enRetard === 0,
                'note' => 'date de livraison prévue déjà dépassée',
                'icon' => 'AlertTriangle',
                'color' => 'amber',
                'highlight' => $enRetard > 0,
            ],
            [
                'key' => 'successRate',
                'label' => 'Taux de réussite',
                'value' => number_format($tauxReussite, 1, ',', ' ').' %',
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'livraisons au statut « livrée », toutes confondues',
                'icon' => 'ClipboardList',
                'color' => 'violet',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Delivery $delivery): array
    {
        return [
            'ref' => '#EXP-'.$delivery->id,
            'route' => $this->routeLabel($delivery),
            'status' => $this->statusLabel($delivery->statut),
            'statusColor' => $this->statusColor($delivery->statut),
            'date' => $delivery->date_livraison !== null ? FrenchDateFormatter::jourMois($delivery->date_livraison) : '—',
        ];
    }

    private function routeLabel(Delivery $delivery): string
    {
        $origine = $delivery->storageZone?->nom ?? '—';

        $villes = $delivery->lines
            ->map(fn ($ligne) => $ligne->customer?->ville)
            ->filter()
            ->unique()
            ->values();

        if ($villes->isEmpty()) {
            return "{$origine} → —";
        }

        if ($villes->count() === 1) {
            return "{$origine} → {$villes->first()}";
        }

        return "{$origine} → {$villes->count()} destinations";
    }

    private function statusLabel(DeliveryStatus $statut): string
    {
        return match ($statut) {
            DeliveryStatus::Planifiee => 'Planifiée',
            DeliveryStatus::EnCours => 'En cours',
            DeliveryStatus::Livree => 'Livrée',
            DeliveryStatus::Annulee => 'Annulée',
        };
    }

    private function statusColor(DeliveryStatus $statut): string
    {
        return match ($statut) {
            DeliveryStatus::Planifiee => 'amber',
            DeliveryStatus::EnCours => 'blue',
            DeliveryStatus::Livree => 'emerald',
            DeliveryStatus::Annulee => 'red',
        };
    }

    /**
     * Detailed, ordered stop-by-stop view of one Delivery — feeds both the
     * planning/tracking section of Livraisons.jsx and FeuilleDeRoute.jsx.
     *
     * @return array<string, mixed>
     */
    private function presentTournee(Delivery $delivery, DeliveryCostService $costService): array
    {
        $quantiteTotale = (float) $delivery->lines->sum(fn (DeliveryLine $ligne) => (float) ($ligne->sale?->quantite ?? 0));
        $capacite = (float) ($delivery->vehicle?->capacite ?? 0);

        $sessionOuverte = $delivery->pickingSessions->firstWhere('fin', null);
        $derniereSessionTerminee = $delivery->pickingSessions->first(fn ($s) => $s->fin !== null);
        $cout = $costService->pourTournee($delivery);

        return [
            'id' => $delivery->id,
            'ref' => '#EXP-'.$delivery->id,
            'vehicleNom' => $delivery->vehicle?->nom ?? '—',
            'zoneNom' => $delivery->storageZone?->nom ?? '—',
            'date' => $delivery->date_livraison !== null ? FrenchDateFormatter::jourMois($delivery->date_livraison) : '—',
            'statut' => $delivery->statut->value,
            'statutLabel' => $this->statusLabel($delivery->statut),
            'quantiteTotale' => $quantiteTotale,
            'capacite' => $capacite,
            'tauxRemplissage' => $capacite > 0 ? ($quantiteTotale / $capacite) * 100.0 : 0.0,
            'pickingEnCours' => $sessionOuverte !== null,
            'pickingDerniereDureeLabel' => $derniereSessionTerminee !== null ? DureeFormatter::libelle($derniereSessionTerminee->dureeSecondes()) : null,
            'coutDistanceKm' => $cout->distanceKm,
            'coutDh' => $cout->coutDh,
            'coutIndisponibleRaison' => $cout->raisonIndisponible,
            'lines' => $delivery->lines->map(fn (DeliveryLine $ligne) => [
                'id' => $ligne->id,
                'ordre' => $ligne->ordre,
                'customerNom' => $ligne->customer?->nom ?? '—',
                'ville' => $ligne->customer?->ville ?? '—',
                'quantite' => $ligne->sale !== null ? (float) $ligne->sale->quantite : null,
                'statut' => $ligne->statut->value,
                'motif' => $ligne->motif,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function lineStatusLabels(): array
    {
        return [
            DeliveryLineStatus::EnAttente->value => 'En attente',
            DeliveryLineStatus::Livree->value => 'Livrée',
            DeliveryLineStatus::NonLivree->value => 'Non livrée',
            DeliveryLineStatus::Reportee->value => 'Reportée',
        ];
    }
}
