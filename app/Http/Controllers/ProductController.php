<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Services\Plans\QuotaTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Produits" screen — /produits. No existing mock page covered this entity
 * (see docs/frontend-inventory.md — Produits/Clients were never mocked);
 * resources/js/Pages/Produits.jsx was built new, copying the card/table
 * classes of resources/js/components/logistics-dashboard/pages/
 * SuppliersPage.jsx (closest sibling: a simple card containing a title +
 * table of directory rows), plus the inline add/edit/delete form pattern
 * already established by resources/js/Pages/AlertsJournal.jsx (toggle-open
 * inline `useForm`, per-field small red error text, the shared
 * `rounded-full bg-brand-600 ...` submit-button family).
 *
 * `Product` uses SoftDeletes (App\Models\Concerns\BelongsToCompany also
 * applies the per-company global scope, so implicit route-model binding
 * below 404s on another company's product). `destroy()` therefore performs
 * a normal soft delete: the row disappears from index() (default query
 * excludes trashed) without losing history. `actif` is a separate boolean
 * column from `deleted_at` — the mock has no "restore from trash" affordance,
 * so per CLAUDE.md's frozen-design rule we don't invent one; the existing
 * `actif` toggle is instead wired as a plain field on the edit form
 * (cheap `update()`), matching the mission's fallback guidance.
 */
class ProductController extends Controller
{
    public function __construct(private readonly QuotaTracker $quotaTracker) {}

    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        $produits = Product::where('company_id', $companyId)
            ->with('supplier')
            ->orderBy('designation')
            ->get();

        return Inertia::render('Produits', [
            'produits' => $produits->map(fn (Product $p) => $this->present($p))->values()->all(),
            'fournisseurs' => Supplier::where('company_id', $companyId)
                ->orderBy('nom')
                ->get(['id', 'nom'])
                ->map(fn (Supplier $s) => ['id' => $s->id, 'nom' => $s->nom])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = $request->user()->company_id;

        // Prompt 16 — quantitative limit, checked before validation so a
        // company at its cap gets a clear message rather than a silently
        // -rejected form; existing products are never affected either way.
        $quota = $this->quotaTracker->produits($companyId);
        if ($quota->limiteAtteinte()) {
            return back()->with('error', $quota->message());
        }

        $donnees = $request->validate($this->rules($companyId, null), $this->messages());

        $donnees['company_id'] = $companyId;
        $donnees['actif'] = true;
        $donnees['perissable'] = $request->boolean('perissable');
        $donnees['supplier_id'] = $donnees['supplier_id'] ?? null;

        Product::create($donnees);

        return back()->with('success', 'Produit créé.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $companyId = $request->user()->company_id;

        $donnees = $request->validate($this->rules($companyId, $product->id), $this->messages());

        $donnees['actif'] = $request->boolean('actif');
        $donnees['perissable'] = $request->boolean('perissable');
        $donnees['supplier_id'] = $donnees['supplier_id'] ?? null;

        $product->update($donnees);

        return back()->with('success', 'Produit mis à jour.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $product->delete();

        return back()->with('success', 'Produit supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(int $companyId, ?int $ignoreId): array
    {
        return [
            'reference' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'reference')
                    ->where(fn ($q) => $q->where('company_id', $companyId))
                    ->ignore($ignoreId),
            ],
            'designation' => ['required', 'string', 'max:255'],
            'gamme' => ['required', 'string', 'max:255'],
            'marque' => ['required', 'string', 'max:255'],
            'unite' => ['required', 'string', 'max:255'],
            'prix_achat' => ['required', 'numeric', 'min:0'],
            'prix_vente' => ['required', 'numeric', 'min:0'],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
            'perissable' => ['sometimes', 'boolean'],
            'duree_vie_jours' => ['nullable', 'integer', 'min:1'],
            'conditionnement_multiple' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'reference.required' => "La référence est obligatoire.",
            'reference.max' => "La référence ne peut pas dépasser 255 caractères.",
            'reference.unique' => 'Cette référence est déjà utilisée par un autre produit de votre entreprise.',
            'designation.required' => 'La désignation est obligatoire.',
            'designation.max' => 'La désignation ne peut pas dépasser 255 caractères.',
            'gamme.required' => 'La gamme est obligatoire.',
            'marque.required' => 'La marque est obligatoire.',
            'unite.required' => "L'unité est obligatoire.",
            'prix_achat.required' => "Le prix d'achat est obligatoire.",
            'prix_achat.numeric' => "Le prix d'achat doit être un nombre.",
            'prix_achat.min' => "Le prix d'achat doit être positif.",
            'prix_vente.required' => 'Le prix de vente est obligatoire.',
            'prix_vente.numeric' => 'Le prix de vente doit être un nombre.',
            'prix_vente.min' => 'Le prix de vente doit être positif.',
            'supplier_id.integer' => 'Le fournisseur sélectionné est invalide.',
            'supplier_id.exists' => 'Le fournisseur sélectionné est invalide.',
            'duree_vie_jours.integer' => 'La durée de vie doit être un nombre entier de jours.',
            'duree_vie_jours.min' => 'La durée de vie doit être supérieure à 0.',
            'conditionnement_multiple.numeric' => 'Le multiple de conditionnement doit être un nombre.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Product $product): array
    {
        return [
            'id' => $product->id,
            'reference' => $product->reference,
            'designation' => $product->designation,
            'gamme' => $product->gamme,
            'marque' => $product->marque,
            'unite' => $product->unite,
            'prixAchat' => (float) $product->prix_achat,
            'prixVente' => (float) $product->prix_vente,
            'supplierId' => $product->supplier_id,
            'supplierNom' => $product->supplier?->nom,
            'actif' => (bool) $product->actif,
            'perissable' => (bool) $product->perissable,
            'dureeVieJours' => $product->duree_vie_jours,
            'conditionnementMultiple' => $product->conditionnement_multiple !== null ? (float) $product->conditionnement_multiple : null,
        ];
    }
}
