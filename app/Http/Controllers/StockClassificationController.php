<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Enums\StockClassificationStatus;
use App\Jobs\RecalculateStockClassification;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\StockClassification;
use App\Models\StorageZone;
use App\Models\Supplier;
use App\Services\Achats\ConditionnementRounder;
use App\Services\Achats\PrixAchatAnalyzer;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Stocks" screen (Agent Stock) — resources/js/Pages/Stock.jsx, moved from
 * the pre-built logistics-dashboard mock (see docs/frontend-inventory.md
 * section 2.5 / 6). Classification itself is computed by
 * App\Jobs\RecalculateStockClassification (via
 * App\Services\Inventory\StockClassifier) and persisted to
 * `stock_classifications`; this controller only reads that back, applies
 * server-side filters, and renders — plus the two mutation endpoints
 * (manual recompute, accept an order proposal), each thin per CLAUDE.md:
 * validate -> service/model -> Inertia redirect.
 */
class StockClassificationController extends Controller
{
    public function __construct(
        private readonly ConditionnementRounder $conditionnementRounder,
        private readonly PrixAchatAnalyzer $prixAchatAnalyzer,
    ) {}

    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        $filtres = [
            'statut' => $request->query('statut'),
            'gamme' => $request->query('gamme'),
            'fournisseur' => $request->query('fournisseur'),
            'zone' => $request->query('zone'),
        ];

        $query = Product::query()
            ->where('company_id', $companyId)
            ->where('actif', true)
            ->with(['stockClassification.fournisseurSuggere', 'stockItems.storageZone']);

        if (! empty($filtres['statut'])) {
            $statut = $filtres['statut'];
            $query->whereHas('stockClassification', fn ($q) => $q->where('statut', $statut));
        }

        if (! empty($filtres['gamme'])) {
            $query->where('gamme', $filtres['gamme']);
        }

        if (! empty($filtres['fournisseur'])) {
            $query->where('supplier_id', (int) $filtres['fournisseur']);
        }

        if (! empty($filtres['zone'])) {
            // "Filtrable par zone" : la classification est calculée par
            // produit, agrégée sur toutes ses zones de stockage — il n'y a
            // donc pas de classification "par zone" à proprement parler.
            // Interprétation retenue : n'afficher que les produits ayant du
            // stock dans la zone sélectionnée (jointure via stock_items).
            $zoneId = (int) $filtres['zone'];
            $query->whereHas('stockItems', fn ($q) => $q->where('storage_zone_id', $zoneId));
        }

        $produits = $query->orderBy('designation')->get();

        return Inertia::render('Stock', [
            'stockStats' => $this->buildStats($companyId),
            'stockItems' => $produits->map(fn (Product $p) => $this->presentProduct($p))->values()->all(),
            'stockStatusLabels' => collect(StockClassificationStatus::cases())
                ->mapWithKeys(fn (StockClassificationStatus $s) => [$s->value => $s->label()])
                ->all(),
            'filtres' => $filtres,
            'filtreOptions' => [
                'statuts' => collect(StockClassificationStatus::cases())
                    ->map(fn (StockClassificationStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                    ->values()->all(),
                'gammes' => Product::where('company_id', $companyId)->where('actif', true)
                    ->whereNotNull('gamme')->distinct()->orderBy('gamme')->pluck('gamme')->values()->all(),
                'fournisseurs' => Supplier::where('company_id', $companyId)->where('actif', true)
                    ->orderBy('nom')->get(['id', 'nom'])->map(fn ($s) => ['id' => $s->id, 'nom' => $s->nom])->all(),
                'zones' => StorageZone::where('company_id', $companyId)
                    ->orderBy('nom')->get(['id', 'nom'])->map(fn ($z) => ['id' => $z->id, 'nom' => $z->nom])->all(),
            ],
        ]);
    }

    /**
     * On-demand recompute for the current company (see
     * App\Jobs\RecalculateStockClassification for how rows are computed).
     */
    public function recalculer(Request $request): RedirectResponse
    {
        RecalculateStockClassification::dispatch($request->user()->company_id);

        return back()->with('success', 'Le recalcul du classement des stocks a été lancé.');
    }

    /**
     * Turns a RisqueRupture classification's persisted proposal (quantité
     * suggérée, fournisseur suggéré) into a line on a draft PurchaseOrder.
     *
     * ## Grouped by supplier — "pour limiter les frais et atteindre les
     * minimums de commande"
     *
     * Rather than one PurchaseOrder per acceptance, every RisqueRupture
     * proposal accepted for the same supplier lands on that supplier's
     * SINGLE open `brouillon` order (created on first acceptance, reused on
     * every later one) as an additional line — so several products from the
     * same supplier accepted separately still consolidate into one order by
     * the time it's actually sent (App\Http\Controllers\AchatController::
     * envoyer()), which is what lets a small order reach a supplier's
     * minimum order amount. The lookup is now a plain natural key
     * (company+supplier+brouillon), no longer date-scoped: a standing draft
     * accumulates lines until sent, at which point its status moves on and
     * the NEXT acceptance for that supplier opens a fresh brouillon.
     *
     * Double-submit guard: PurchaseOrderLine::firstOrCreate on
     * (company+order+product) means a resubmission (e.g. the user
     * navigating back and re-posting the exact same acceptance) reuses the
     * existing line instead of duplicating it or bumping its quantity — the
     * same idempotent-upsert philosophy already used by
     * App\Services\Import\ImportWriter. Two DIFFERENT products for the same
     * supplier, on the other hand, each get their own line on that same
     * order (proven by
     * StockClassificationTest::test_accepting_risque_rupture_proposals_for_two_products_from_the_same_supplier_lands_on_the_same_draft_order).
     * The primary defense against an accidental double click is still on
     * the frontend: the "Accepter" button is disabled while useForm's
     * `processing` flag is true. A genuine simultaneous double POST (two
     * requests racing, not just a double click) is not fully serialized
     * here (no unique DB constraint on purchase_orders/purchase_order_lines
     * for these natural keys), an accepted, documented limitation rather
     * than a schema change to existing tables.
     */
    public function accepterProposition(Request $request, StockClassification $stockClassification): RedirectResponse
    {
        if ($stockClassification->statut !== StockClassificationStatus::RisqueRupture
            || $stockClassification->fournisseur_suggere_id === null
            || $stockClassification->quantite_suggeree === null
            || (float) $stockClassification->quantite_suggeree <= 0.0) {
            return back()->with('error', "Cette proposition de commande n'est plus valide.");
        }

        $supplier = Supplier::findOrFail($stockClassification->fournisseur_suggere_id);
        $product = Product::findOrFail($stockClassification->product_id);

        // Phase 2 §2 — rounded up to the product's packaging multiple
        // (colis/palette) when one is configured; untouched otherwise.
        $quantite = $this->conditionnementRounder->arrondir(
            (float) $stockClassification->quantite_suggeree,
            $product->conditionnement_multiple !== null ? (float) $product->conditionnement_multiple : null,
        );

        // Phase 2 §1 — pre-filled from the last price actually paid to this
        // supplier for this product, falling back to the product's current
        // purchase price; stays fully editable afterwards on the Achats page.
        $prixUnitaire = $this->prixAchatAnalyzer->dernierPrixConnu(
            $stockClassification->company_id,
            $product->id,
            $supplier->id,
        ) ?? (float) $product->prix_achat;

        DB::transaction(function () use ($stockClassification, $supplier, $quantite, $prixUnitaire): void {
            $purchaseOrder = PurchaseOrder::where('company_id', $stockClassification->company_id)
                ->where('supplier_id', $supplier->id)
                ->where('statut', PurchaseOrderStatus::Brouillon->value)
                ->first();

            if ($purchaseOrder === null) {
                $purchaseOrder = PurchaseOrder::create([
                    'company_id' => $stockClassification->company_id,
                    'supplier_id' => $supplier->id,
                    'date_commande' => now()->toDateString(),
                    'statut' => PurchaseOrderStatus::Brouillon->value,
                ]);
            }

            PurchaseOrderLine::firstOrCreate(
                [
                    'company_id' => $stockClassification->company_id,
                    'purchase_order_id' => $purchaseOrder->id,
                    'product_id' => $stockClassification->product_id,
                ],
                [
                    'quantite_commandee' => $quantite,
                    'quantite_recue' => 0,
                    'prix_unitaire_commande' => $prixUnitaire,
                ],
            );
        });

        return back()->with('success', sprintf('Ligne ajoutée au brouillon de commande groupé pour %s.', $supplier->nom));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildStats(int $companyId): array
    {
        $total = Product::where('company_id', $companyId)->where('actif', true)->count();

        $parStatut = StockClassification::where('company_id', $companyId)
            ->selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $enAlerte = ($parStatut[StockClassificationStatus::StockFaible->value] ?? 0)
            + ($parStatut[StockClassificationStatus::RisqueRupture->value] ?? 0);

        $rotationFaible = $parStatut[StockClassificationStatus::RotationFaible->value] ?? 0;

        $valeurStock = (float) DB::table('stock_items')
            ->join('products', 'products.id', '=', 'stock_items.product_id')
            ->where('stock_items.company_id', $companyId)
            ->where('products.actif', true)
            ->sum(DB::raw('stock_items.quantite_disponible * products.prix_achat'));

        return [
            [
                'key' => 'skus',
                'label' => 'SKU actifs',
                'value' => (string) $total,
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'Produits actifs, tous statuts confondus.',
                'icon' => 'Boxes',
                'color' => 'blue',
            ],
            [
                'key' => 'low',
                'label' => 'Stock faible / rupture',
                'value' => (string) $enAlerte,
                'change' => '—',
                'changeDirection' => $enAlerte > 0 ? 'up' : 'down',
                'changeGood' => $enAlerte === 0,
                'note' => 'Produits en stock faible ou en risque de rupture.',
                'icon' => 'AlertTriangle',
                'color' => 'amber',
                'highlight' => $enAlerte > 0,
            ],
            [
                'key' => 'value',
                'label' => 'Valeur du stock',
                'value' => $this->formatMontant($valeurStock),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'Stock disponible × prix d\'achat, produits actifs.',
                'icon' => 'Euro',
                'color' => 'violet',
            ],
            [
                'key' => 'turnover',
                'label' => 'Rotation faible',
                'value' => (string) $rotationFaible,
                'change' => '—',
                'changeDirection' => $rotationFaible > 0 ? 'up' : 'down',
                'changeGood' => $rotationFaible === 0,
                'note' => 'Produits classés en rotation faible (voir Paramètres).',
                'icon' => 'RefreshCcw',
                'color' => 'cyan',
            ],
        ];
    }

    private function formatMontant(float $valeur): string
    {
        return Money::dhAbrege($valeur);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentProduct(Product $product): array
    {
        $classification = $product->stockClassification;
        $statut = $classification?->statut?->value ?? StockClassificationStatus::StockNormal->value;

        $zones = $product->stockItems
            ->map(fn ($item) => $item->storageZone?->nom)
            ->filter()
            ->unique()
            ->values();

        $stock = (float) $product->stockItems->sum('quantite_disponible');

        $proposition = null;
        if ($statut === StockClassificationStatus::RisqueRupture->value && $classification !== null) {
            $proposition = [
                'classificationId' => $classification->id,
                'quantiteSuggeree' => $classification->quantite_suggeree !== null
                    ? (float) $classification->quantite_suggeree
                    : null,
                'fournisseurNom' => $classification->fournisseurSuggere?->nom,
                'echeance' => $classification->echeance !== null
                    ? FrenchDateFormatter::jourMois($classification->echeance)
                    : null,
                'coutEstime' => $classification->cout_estime !== null
                    ? (float) $classification->cout_estime
                    : null,
            ];
        }

        return [
            'sku' => $product->reference,
            'product' => $product->designation,
            'warehouse' => $zones->isEmpty() ? '—' : $zones->implode(', '),
            'stock' => $stock,
            'status' => $statut,
            'raison' => $classification?->raison,
            'proposition' => $proposition,
        ];
    }
}
