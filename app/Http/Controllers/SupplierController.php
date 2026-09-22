<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Services\Achats\PrixAchatAnalyzer;
use App\Services\Achats\Results\PrixEvolutionResult;
use App\Services\Achats\SupplierLeadTimeEstimator;
use App\Services\Logistics\SupplierReliabilityScorer;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Fournisseurs" screen — /fournisseurs. Wires the existing mock
 * resources/js/components/logistics-dashboard/pages/SuppliersPage.jsx
 * (see docs/frontend-inventory.md) into a real standalone Inertia page
 * (resources/js/Pages/Fournisseurs.jsx, shell copied from Stock.jsx /
 * AlertsJournal.jsx per that established convention), replacing the mock's
 * onTime/quality/score directory columns — which don't correspond to any
 * column on the real `Supplier` model — with the model's actual fields
 * (nom, contact, délai d'annonce, conditions de paiement, actif), while
 * reusing the exact same card/table CSS classes from the mock.
 *
 * `Supplier` uses SoftDeletes + BelongsToCompany: destroy() soft-deletes
 * (disappears from index(), which only sees non-trashed rows by default).
 * The existing `actif` boolean is a separate toggle, wired via update().
 * No field on this table has a unique constraint per the schema (see
 * database/migrations/2026_09_19_035217_create_suppliers_table.php), so no
 * uniqueness rule is invented here per CLAUDE.md.
 */
class SupplierController extends Controller
{
    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        $fournisseurs = Supplier::where('company_id', $companyId)
            ->orderBy('nom')
            ->get();

        return Inertia::render('Fournisseurs', [
            'fournisseurs' => $fournisseurs->map(fn (Supplier $s) => $this->present($s))->values()->all(),
        ]);
    }

    /**
     * "Fiche fournisseur" — /fournisseurs/{supplier}, a brand-new detail page
     * (resources/js/Pages/FournisseurDetail.jsx — no prior mock covers this,
     * confirmed against docs/frontend-inventory.md, so this is newly-
     * commissioned UI per CLAUDE.md's carve-out for genuinely new screens,
     * built from Stock.jsx/Dlc.jsx's card+table classes).
     *
     * Reuses App\Services\Logistics\SupplierReliabilityScorer and
     * App\Services\Achats\SupplierLeadTimeEstimator with the EXACT SAME
     * data-shaping pattern as
     * App\Jobs\RecalculateStockClassification::fiabiliteEtDelaiFournisseur()
     * / App\Console\Commands\RunForecastCommand's equivalent — real incident
     * data, real observed lead time — so this page shows the identical
     * figures those background jobs feed into Agent Stock's reorder-point
     * calculation for this supplier's products, never a separately-derived
     * number. Per the product rule "jamais un score opaque", every component
     * of SupplierReliabilityResult is surfaced, not just the final score.
     */
    public function show(
        Request $request,
        Supplier $supplier,
        SupplierReliabilityScorer $reliabilityScorer,
        SupplierLeadTimeEstimator $leadTimeEstimator,
        PrixAchatAnalyzer $prixAchatAnalyzer,
    ): Response {
        $companyId = $request->user()->company_id;

        /** @var Collection<int, PurchaseOrder> $commandes */
        $commandes = PurchaseOrder::where('company_id', $companyId)
            ->where('supplier_id', $supplier->id)
            ->with('lines.product')
            ->orderByDesc('date_commande')
            ->get();

        $commandesFiabilite = $commandes->whereNotNull('date_promise')
            ->map(fn (PurchaseOrder $po): array => [
                'datePromise' => new DateTimeImmutable($po->date_promise->format('Y-m-d')),
                'dateReceptionReelle' => $po->date_reception_reelle !== null
                    ? new DateTimeImmutable($po->date_reception_reelle->format('Y-m-d'))
                    : null,
                'incident' => $po->lines->contains(fn (PurchaseOrderLine $l): bool => (bool) $l->incident),
            ])
            ->values()
            ->all();

        $fiabilite = $reliabilityScorer->calculer($commandesFiabilite);

        $commandesDelai = $commandes
            ->map(fn (PurchaseOrder $po): array => [
                'dateCommande' => new DateTimeImmutable($po->date_commande->format('Y-m-d')),
                'dateReceptionReelle' => $po->date_reception_reelle !== null
                    ? new DateTimeImmutable($po->date_reception_reelle->format('Y-m-d'))
                    : null,
            ])
            ->values()
            ->all();

        $delaiReelConstate = $leadTimeEstimator->estimer($commandesDelai);

        $produits = Product::where('company_id', $companyId)
            ->where('supplier_id', $supplier->id)
            ->orderBy('designation')
            ->get();

        $incidents = $commandes
            ->flatMap(fn (PurchaseOrder $po) => $po->lines
                ->filter(fn (PurchaseOrderLine $l): bool => (bool) $l->incident)
                ->map(fn (PurchaseOrderLine $l): array => [
                    'commande' => '#PO-'.$po->id,
                    'date' => $po->date_reception_reelle?->format('d/m/Y'),
                    'produit' => $l->product?->designation ?? '—',
                    'motif' => $l->motif_incident,
                ]))
            ->values()
            ->all();

        return Inertia::render('FournisseurDetail', [
            'fournisseur' => $this->present($supplier),
            'produits' => $produits->map(fn (Product $p) => [
                'id' => $p->id,
                'reference' => $p->reference,
                'designation' => $p->designation,
                'prixAchat' => (float) $p->prix_achat,
            ])->values()->all(),
            // Phase 2 §1 — deferred: one App\Services\Achats\PrixAchatAnalyzer
            // call per product supplied by this fournisseur (bounded by
            // $produits, already scoped to this supplier — never the whole
            // catalogue).
            'evolutionPrix' => Inertia::defer(fn () => $produits->map(fn (Product $p) => [
                'productId' => $p->id,
                'productNom' => $p->designation,
                ...$this->presentEvolution($prixAchatAnalyzer->evolutionProduit($companyId, $p->id, $supplier->id, CarbonImmutable::now())),
            ])->values()->all()),
            'delaiAnnonceJours' => $supplier->delai_annonce_jours,
            'delaiReelConstateJours' => $delaiReelConstate !== null ? round($delaiReelConstate, 1) : null,
            'echantillonMinimumDelai' => SupplierLeadTimeEstimator::SEUIL_ECHANTILLON_FIABLE,
            'fiabilite' => [
                'ecartMoyenJours' => $fiabilite->ecartMoyenJours !== null ? round($fiabilite->ecartMoyenJours, 1) : null,
                'tauxRetard' => $fiabilite->tauxRetard !== null ? round($fiabilite->tauxRetard * 100) : null,
                'nombreIncidents' => $fiabilite->nombreIncidents,
                'score' => $fiabilite->score !== null ? round($fiabilite->score) : null,
                'confidence' => $fiabilite->confidence->value,
                'confidenceLabel' => $fiabilite->confidence->label(),
                'explication' => $fiabilite->explication,
            ],
            'incidents' => $incidents,
            'purchaseOrderStatusLabels' => $this->purchaseOrderStatusLabels(),
            'commandes' => $commandes->map(fn (PurchaseOrder $po) => [
                'id' => $po->id,
                'po' => '#PO-'.$po->id,
                'statut' => $po->statut->value,
                'dateCommande' => $po->date_commande?->format('d/m/Y'),
                'datePromise' => $po->date_promise?->format('d/m/Y'),
                'dateReceptionReelle' => $po->date_reception_reelle?->format('d/m/Y'),
                'lignes' => $po->lines->map(fn (PurchaseOrderLine $l) => [
                    'produit' => $l->product?->designation ?? '—',
                    'quantiteCommandee' => (float) $l->quantite_commandee,
                    'quantiteRecue' => (float) $l->quantite_recue,
                    'ecart' => round((float) $l->quantite_recue - (float) $l->quantite_commandee, 3),
                    'incident' => (bool) $l->incident,
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentEvolution(PrixEvolutionResult $evolution): array
    {
        return [
            'disponible' => $evolution->disponible,
            'raisonIndisponible' => $evolution->raisonIndisponible,
            'evolutionMensuelle' => $evolution->evolutionMensuelle,
            'variationPourcentage' => $evolution->variationRecentePourcentage,
            'hausseDurable' => $evolution->hausseDurable,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function purchaseOrderStatusLabels(): array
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

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());

        $donnees['company_id'] = $request->user()->company_id;
        $donnees['actif'] = true;

        Supplier::create($donnees);

        return back()->with('success', 'Fournisseur créé.');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());

        $donnees['actif'] = $request->boolean('actif');

        $supplier->update($donnees);

        return back()->with('success', 'Fournisseur mis à jour.');
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->delete();

        return back()->with('success', 'Fournisseur supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:255'],
            'delai_annonce_jours' => ['required', 'integer', 'min:0'],
            'conditions_paiement' => ['nullable', 'string', 'max:255'],
            'montant_minimum_commande' => ['nullable', 'numeric', 'min:0'],
            'quantite_minimum_commande' => ['nullable', 'numeric', 'min:0'],
            'franco_de_port_dh' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'contact.max' => 'Le contact ne peut pas dépasser 255 caractères.',
            'delai_annonce_jours.required' => "Le délai d'annonce est obligatoire.",
            'delai_annonce_jours.integer' => "Le délai d'annonce doit être un nombre entier de jours.",
            'delai_annonce_jours.min' => "Le délai d'annonce doit être positif.",
            'conditions_paiement.max' => 'Les conditions de paiement ne peuvent pas dépasser 255 caractères.',
            'montant_minimum_commande.numeric' => 'Le montant minimum de commande doit être un nombre.',
            'quantite_minimum_commande.numeric' => 'La quantité minimum de commande doit être un nombre.',
            'franco_de_port_dh.numeric' => 'Le franco de port doit être un nombre.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Supplier $supplier): array
    {
        return [
            'id' => $supplier->id,
            'nom' => $supplier->nom,
            'contact' => $supplier->contact,
            'delaiAnnonceJours' => $supplier->delai_annonce_jours,
            'conditionsPaiement' => $supplier->conditions_paiement,
            'montantMinimumCommande' => $supplier->montant_minimum_commande !== null ? (float) $supplier->montant_minimum_commande : null,
            'quantiteMinimumCommande' => $supplier->quantite_minimum_commande !== null ? (float) $supplier->quantite_minimum_commande : null,
            'francoDePortDh' => $supplier->franco_de_port_dh !== null ? (float) $supplier->franco_de_port_dh : null,
            'actif' => (bool) $supplier->actif,
        ];
    }
}
