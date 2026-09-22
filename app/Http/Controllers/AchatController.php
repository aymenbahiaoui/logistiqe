<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Services\Achats\Exceptions\TransitionInvalidePurchaseOrderException;
use App\Services\Achats\MinimumCommandeChecker;
use App\Services\Achats\PrixAchatAnalyzer;
use App\Services\Achats\PurchaseOrderLifecycleService;
use App\Services\Achats\PurchaseOrderReceptionService;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Support\Money;
use Carbon\CarbonImmutable;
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
    public function __construct(
        private readonly MinimumCommandeChecker $minimumCommandeChecker,
        private readonly PrixAchatAnalyzer $prixAchatAnalyzer,
    ) {}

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
            'evolutionPrix' => Inertia::defer(fn () => $this->produitsAvecHaussePrix($companyId)),
        ]);
    }

    /**
     * Phase 2 §1 — edits a draft (`brouillon`) order's unit prices/discount,
     * pre-filled at creation time (see
     * StockClassificationController::accepterProposition()) but always
     * modifiable before the order is sent, per the mission spec.
     */
    public function modifierPrix(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if ($purchaseOrder->statut !== PurchaseOrderStatus::Brouillon) {
            return back()->with('error', 'Le prix ne peut être modifié que sur une commande encore en brouillon.');
        }

        $donnees = $request->validate([
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.purchase_order_line_id' => ['required', 'integer'],
            'lignes.*.prix_unitaire_commande' => ['nullable', 'numeric', 'min:0'],
            'lignes.*.remise_pourcentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $lignesParId = $purchaseOrder->lines()->get()->keyBy('id');

        foreach ($donnees['lignes'] as $donneesLigne) {
            $ligne = $lignesParId->get((int) $donneesLigne['purchase_order_line_id']);

            if ($ligne === null) {
                continue;
            }

            $ligne->update([
                'prix_unitaire_commande' => $donneesLigne['prix_unitaire_commande'] ?? null,
                'remise_pourcentage' => $donneesLigne['remise_pourcentage'] ?? null,
            ]);
        }

        return back()->with('success', 'Prix mis à jour.');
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
            'lignes.*.prix_unitaire_recu' => ['nullable', 'numeric', 'min:0'],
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
            fn (PurchaseOrderLine $ligne): float => (float) $ligne->quantite_commandee
                * (float) ($ligne->prix_unitaire_commande ?? $ligne->product?->prix_achat ?? 0)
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

        // Phase 2 §2 — soft, never-blocking minimum-order check (DH and/or
        // quantity, whichever the supplier has configured). Only meaningful
        // for a still-editable brouillon; a sent order's minimum is a moot
        // point by then.
        $minimum = $po->statut === PurchaseOrderStatus::Brouillon
            ? $this->minimumCommandeChecker->verifier($po)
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
            // HARD enforcement (blocking "envoyer" below the minimum), just
            // an informational figure plus (below) a soft warning the user
            // can knowingly override.
            'montantMinimum' => $montantMinimum,
            'pourcentageMinimum' => ($montantMinimum !== null && $montantMinimum > 0)
                ? (int) round(($montantCommande / $montantMinimum) * 100)
                : null,
            'minimumAtteint' => $minimum?->seuilAtteint,
            'montantManquantDh' => $minimum?->montantManquantDh !== null ? Money::dh($minimum->montantManquantDh) : null,
            'quantiteManquante' => $minimum?->quantiteManquante,
            'produitsSuggeres' => $minimum?->produitsSuggeres ?? [],
            'lines' => $po->lines->map(fn (PurchaseOrderLine $ligne) => [
                'id' => $ligne->id,
                'product' => $ligne->product?->designation ?? '—',
                'quantiteCommandee' => (float) $ligne->quantite_commandee,
                'quantiteRecue' => (float) $ligne->quantite_recue,
                'quantiteRestante' => (float) $ligne->quantiteRestante(),
                'incident' => (bool) $ligne->incident,
                'motifIncident' => $ligne->motif_incident,
                'prixUnitaireCommande' => $ligne->prix_unitaire_commande !== null ? (float) $ligne->prix_unitaire_commande : null,
                'prixUnitaireRecu' => $ligne->prix_unitaire_recu !== null ? (float) $ligne->prix_unitaire_recu : null,
                'remisePourcentage' => $ligne->remise_pourcentage !== null ? (float) $ligne->remise_pourcentage : null,
            ])->values()->all(),
        ];
    }

    /**
     * Phase 2 §1 — products whose received/ordered price shows a durable
     * increase (App\Services\Achats\PrixAchatAnalyzer), across every product
     * this company has ever priced on a purchase order line. Only iterates
     * products that genuinely HAVE priced lines (one query to find them),
     * never the full catalogue.
     *
     * @return list<array<string, mixed>>
     */
    private function produitsAvecHaussePrix(int $companyId): array
    {
        $productIds = PurchaseOrderLine::where('company_id', $companyId)
            ->where(function ($q) {
                $q->whereNotNull('prix_unitaire_recu')->orWhereNotNull('prix_unitaire_commande');
            })
            ->distinct()
            ->pluck('product_id');

        if ($productIds->isEmpty()) {
            return [];
        }

        $noms = Product::whereIn('id', $productIds)->pluck('designation', 'id');
        $dateReference = CarbonImmutable::now();

        $resultats = [];
        foreach ($productIds as $productId) {
            $evolution = $this->prixAchatAnalyzer->evolutionProduit($companyId, $productId, null, $dateReference);

            if (! $evolution->disponible || ! $evolution->hausseDurable) {
                continue;
            }

            $resultats[] = [
                'productId' => $productId,
                'productNom' => $noms[$productId] ?? "Produit #{$productId}",
                'variationPourcentage' => $evolution->variationRecentePourcentage,
                'evolutionMensuelle' => $evolution->evolutionMensuelle,
            ];
        }

        usort($resultats, fn (array $a, array $b): int => $b['variationPourcentage'] <=> $a['variationPourcentage']);

        return array_slice($resultats, 0, 10);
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
