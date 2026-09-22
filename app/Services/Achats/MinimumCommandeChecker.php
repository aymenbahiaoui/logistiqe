<?php

namespace App\Services\Achats;

use App\Enums\StockClassificationStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\Achats\Results\MinimumCommandeResult;

/**
 * Phase 2 §2 — soft, never-blocking check of a draft purchase order against
 * its supplier's configured minimums (DH and/or quantity, independently —
 * see 2026_09_24_090002_add_conditions_to_suppliers_table.php). Never
 * prevents sending an order; only reports what's missing and which nearly-
 * due products (already StockFaible for this same supplier) could close the
 * gap, so the person sending the order can decide knowingly.
 */
final class MinimumCommandeChecker
{
    private const NOMBRE_SUGGESTIONS = 5;

    public function verifier(PurchaseOrder $purchaseOrder): MinimumCommandeResult
    {
        $supplier = $purchaseOrder->supplier;

        if ($supplier === null || ($supplier->montant_minimum_commande === null && $supplier->quantite_minimum_commande === null)) {
            return MinimumCommandeResult::aucunSeuilConfigure();
        }

        $purchaseOrder->loadMissing('lines.product');

        $montantTotal = (float) $purchaseOrder->lines->sum(
            fn ($ligne) => (float) $ligne->quantite_commandee * (float) ($ligne->prix_unitaire_commande ?? $ligne->product?->prix_achat ?? 0.0)
        );
        $quantiteTotale = (float) $purchaseOrder->lines->sum(fn ($ligne) => (float) $ligne->quantite_commandee);

        $manqueDh = $supplier->montant_minimum_commande !== null
            ? max(0.0, (float) $supplier->montant_minimum_commande - $montantTotal)
            : null;
        $manqueQuantite = $supplier->quantite_minimum_commande !== null
            ? max(0.0, (float) $supplier->quantite_minimum_commande - $quantiteTotale)
            : null;

        $seuilAtteint = ($manqueDh === null || $manqueDh <= 0.0) && ($manqueQuantite === null || $manqueQuantite <= 0.0);

        return new MinimumCommandeResult(
            seuilAtteint: $seuilAtteint,
            montantManquantDh: $manqueDh !== null && $manqueDh > 0.0 ? $manqueDh : null,
            quantiteManquante: $manqueQuantite !== null && $manqueQuantite > 0.0 ? $manqueQuantite : null,
            produitsSuggeres: $seuilAtteint ? [] : $this->suggererProduits($supplier, $purchaseOrder),
        );
    }

    /**
     * @return list<array{id: int, reference: string, designation: string}>
     */
    private function suggererProduits(Supplier $supplier, PurchaseOrder $purchaseOrder): array
    {
        $idsDejaCommandes = $purchaseOrder->lines->pluck('product_id')->all();

        return Product::where('company_id', $supplier->company_id)
            ->where('supplier_id', $supplier->id)
            ->whereNotIn('id', $idsDejaCommandes)
            ->whereHas('stockClassification', fn ($q) => $q->where('statut', StockClassificationStatus::StockFaible))
            ->limit(self::NOMBRE_SUGGESTIONS)
            ->get(['id', 'reference', 'designation'])
            ->map(fn (Product $p): array => ['id' => $p->id, 'reference' => $p->reference, 'designation' => $p->designation])
            ->all();
    }
}
