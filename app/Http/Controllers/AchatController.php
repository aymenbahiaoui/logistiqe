<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Services\Achats\Exceptions\TransitionInvalidePurchaseOrderException;
use App\Services\Achats\PurchaseOrderLifecycleService;
use App\Services\Achats\PurchaseOrderReceptionService;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Achats" screen — /achats. Wires the existing mock
 * resources/js/components/logistics-dashboard/pages/PurchasingPage.jsx (see
 * docs/frontend-inventory.md) into a real standalone Inertia page
 * (resources/js/Pages/Achats.jsx, shell copied from Stock.jsx/Forecast.jsx
 * per the established convention), using the real `PurchaseOrder` /
 * `PurchaseOrderLine` models seeded in an earlier prompt.
 *
 * ## Lifecycle actions — extended in place, same controller
 *
 * A later task added the purchase-order lifecycle (envoyer/confirmer/
 * recevoir/annuler). Decision: extend THIS controller rather than introduce
 * a dedicated one — it already owns `/achats` and already reads the real
 * `PurchaseOrder`/`PurchaseOrderLine` models, so keeping the whole resource
 * (read + mutate) under one controller/URL family (`/achats/{purchaseOrder}/
 * ...`) is more consistent with this codebase's other resource controllers
 * (e.g. SupplierController owns index/store/update/destroy/show for
 * `/fournisseurs`) than splitting reads and writes across two controllers
 * for the same underlying model. The actual transition/reception business
 * logic lives in App\Services\Achats\PurchaseOrderLifecycleService and
 * App\Services\Achats\PurchaseOrderReceptionService, per CLAUDE.md — this
 * controller only validates, calls one of those, and redirects back with a
 * French flash message.
 *
 * The mock's 4 KPI cards (`purchasingStats`) have no direct equivalent
 * business computation elsewhere in this codebase, so simple, traceable
 * aggregate counts/sums are computed here directly (mirroring
 * ForecastController::buildStats()'s precedent of a private controller
 * method rather than a dedicated service for a handful of straightforward
 * counts) — no fabricated period-over-period deltas (`change: '—'`), same
 * convention as ForecastController's stat cards.
 */
class AchatController extends Controller
{
    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        $commandes = PurchaseOrder::where('company_id', $companyId)
            ->with(['supplier', 'lines.product'])
            ->orderByDesc('date_commande')
            ->get();

        return Inertia::render('Achats', [
            'purchasingStats' => $this->buildStats($companyId, $commandes),
            'purchaseOrders' => $commandes->map(fn (PurchaseOrder $po) => $this->present($po))->values()->all(),
            'purchaseOrderStatusLabels' => $this->statusLabels(),
        ]);
    }

    public function envoyer(Request $request, PurchaseOrder $purchaseOrder, PurchaseOrderLifecycleService $service): RedirectResponse
    {
        try {
            $service->envoyer($purchaseOrder);
        } catch (TransitionInvalidePurchaseOrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Commande envoyée au fournisseur.');
    }

    public function confirmer(Request $request, PurchaseOrder $purchaseOrder, PurchaseOrderLifecycleService $service): RedirectResponse
    {
        try {
            $service->confirmer($purchaseOrder);
        } catch (TransitionInvalidePurchaseOrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Confirmation de la commande enregistrée.');
    }

    public function annuler(Request $request, PurchaseOrder $purchaseOrder, PurchaseOrderLifecycleService $service): RedirectResponse
    {
        try {
            $service->annuler($purchaseOrder);
        } catch (TransitionInvalidePurchaseOrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Commande annulée.');
    }

    public function recevoir(Request $request, PurchaseOrder $purchaseOrder, PurchaseOrderReceptionService $service): RedirectResponse
    {
        $donnees = $request->validate([
            'date_reception_reelle' => ['nullable', 'date'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.purchase_order_line_id' => ['required', 'integer'],
            'lignes.*.quantite_recue' => ['required', 'numeric', 'min:0'],
            'lignes.*.incident' => ['nullable', 'boolean'],
            'lignes.*.motif_incident' => ['nullable', 'string', 'max:255'],
        ], [
            'lignes.required' => 'Au moins une ligne de réception est requise.',
            'lignes.*.quantite_recue.required' => 'La quantité reçue est obligatoire pour chaque ligne.',
            'lignes.*.quantite_recue.numeric' => 'La quantité reçue doit être un nombre.',
            'lignes.*.quantite_recue.min' => 'La quantité reçue ne peut pas être négative.',
        ]);

        try {
            $service->receptionner($purchaseOrder, $donnees['lignes'], $donnees['date_reception_reelle'] ?? null);
        } catch (TransitionInvalidePurchaseOrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Réception enregistrée.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildStats(int $companyId, \Illuminate\Support\Collection $commandes): array
    {
        $enAttente = $commandes->filter(
            fn (PurchaseOrder $po): bool => in_array($po->statut, [
                PurchaseOrderStatus::Envoyee,
                PurchaseOrderStatus::Confirmee,
                PurchaseOrderStatus::PartiellementRecue,
            ], true)
        )->count();

        $depuis = now()->subDays(30)->startOfDay();
        $montant30Jours = $commandes
            ->filter(fn (PurchaseOrder $po): bool => $po->date_commande !== null && $po->date_commande->greaterThanOrEqualTo($depuis))
            ->sum(fn (PurchaseOrder $po): float => $this->montantCommande($po));

        $fournisseursActifs = $commandes->pluck('supplier_id')->filter()->unique()->count();

        return [
            [
                'key' => 'pending',
                'label' => 'Commandes en attente',
                'value' => (string) $enAttente,
                'change' => '—',
                'changeDirection' => $enAttente > 0 ? 'up' : 'down',
                'changeGood' => $enAttente === 0,
                'note' => 'à valider ou en cours de réception',
                'icon' => 'FileClock',
                'color' => 'amber',
                'highlight' => $enAttente > 0,
            ],
            [
                'key' => 'spend',
                'label' => 'Achats (30 jours)',
                'value' => Money::dh($montant30Jours),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'commandes passées sur les 30 derniers jours',
                'icon' => 'Euro',
                'color' => 'blue',
            ],
            [
                'key' => 'activeSuppliers',
                'label' => 'Fournisseurs sollicités',
                'value' => (string) $fournisseursActifs,
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'fournisseurs distincts, toutes commandes confondues',
                'icon' => 'Users',
                'color' => 'violet',
            ],
            [
                'key' => 'total',
                'label' => 'Commandes totales',
                'value' => (string) $commandes->count(),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'toutes commandes, tous statuts confondus',
                'icon' => 'Clock3',
                'color' => 'emerald',
            ],
        ];
    }

    private function montantCommande(PurchaseOrder $po): float
    {
        return (float) $po->lines->sum(
            fn (PurchaseOrderLine $ligne): float => (float) $ligne->quantite_commandee * (float) ($ligne->product?->prix_achat ?? 0)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PurchaseOrder $po): array
    {
        $montantCommande = $this->montantCommande($po);
        $montantMinimum = $po->supplier?->montant_minimum_commande !== null
            ? (float) $po->supplier->montant_minimum_commande
            : null;

        return [
            'id' => $po->id,
            'po' => '#PO-'.$po->id,
            'supplier' => $po->supplier?->nom ?? '—',
            'amount' => Money::dh($montantCommande),
            'status' => $po->statut->value,
            'date' => $po->date_commande !== null
                ? FrenchDateFormatter::jourMois($po->date_commande).' '.$po->date_commande->format('Y')
                : '—',
            // Minimal "vous êtes à X % du minimum" indicator — see
            // Supplier::montant_minimum_commande's migration docblock: no
            // enforcement (blocking "envoyer" below the minimum, etc.), just
            // an informational figure on a brouillon order, since this
            // module is explicitly not an ERP.
            'montantMinimum' => $montantMinimum,
            'pourcentageMinimum' => ($montantMinimum !== null && $montantMinimum > 0)
                ? (int) round(($montantCommande / $montantMinimum) * 100)
                : null,
            'lines' => $po->lines->map(fn (PurchaseOrderLine $ligne) => [
                'id' => $ligne->id,
                'product' => $ligne->product?->designation ?? '—',
                'quantiteCommandee' => (float) $ligne->quantite_commandee,
                'quantiteRecue' => (float) $ligne->quantite_recue,
                'quantiteRestante' => (float) $ligne->quantiteRestante(),
                'incident' => (bool) $ligne->incident,
                'motifIncident' => $ligne->motif_incident,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            PurchaseOrderStatus::Brouillon->value => 'Brouillon',
            PurchaseOrderStatus::Envoyee->value => 'Envoyée',
            PurchaseOrderStatus::Confirmee->value => 'Confirmée',
            PurchaseOrderStatus::PartiellementRecue->value => 'Partiellement reçue',
            PurchaseOrderStatus::Recue->value => 'Reçue',
            PurchaseOrderStatus::Annulee->value => 'Annulée',
        ];
    }
}
