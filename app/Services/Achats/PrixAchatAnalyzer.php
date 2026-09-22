<?php

namespace App\Services\Achats;

use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Services\Achats\Results\ComparaisonFournisseurResult;
use App\Services\Achats\Results\PrixEvolutionResult;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Phase 2 §1 — évolution du prix d'achat par produit/fournisseur sur 12
 * mois, comparaison entre fournisseurs, détection de hausse durable.
 * `prix_unitaire_recu` n'existe que depuis Phase 2 (voir
 * 2026_09_24_090000_add_prix_unitaires_to_purchase_order_lines_table.php) et
 * n'a jamais été inventé rétroactivement pour l'existant — tant qu'il
 * n'existe pas assez de mois distincts avec un prix réel, ce service
 * rapporte honnêtement "non disponible" plutôt que d'extrapoler.
 */
final class PrixAchatAnalyzer
{
    private const MOIS_HISTORIQUE = 12;

    private const MOIS_MINIMUM_POUR_EVOLUTION = 2;

    private const MOIS_FENETRE_TENDANCE = 3;

    private const SEUIL_HAUSSE_DURABLE_POURCENTAGE = 5.0;

    public function evolutionProduit(int $companyId, int $productId, ?int $supplierId, CarbonImmutable $dateReference): PrixEvolutionResult
    {
        $lignes = $this->lignesAvecPrix($companyId, $productId, $supplierId, $dateReference);

        $parMois = [];
        foreach ($lignes as $ligne) {
            $prix = $this->prixLigne($ligne);
            if ($prix === null || $ligne->purchaseOrder === null) {
                continue;
            }

            $mois = CarbonImmutable::parse($ligne->purchaseOrder->date_commande)->format('Y-m');
            $parMois[$mois][] = $prix;
        }

        if (count($parMois) < self::MOIS_MINIMUM_POUR_EVOLUTION) {
            return PrixEvolutionResult::nonDisponible(
                'Pas assez de commandes avec un prix renseigné pour ce produit sur la période — les prix ne '
                    .'sont conservés que depuis la mise en place de ce suivi, jamais reconstitués rétroactivement.',
            );
        }

        ksort($parMois);
        $evolution = [];
        foreach ($parMois as $mois => $prix) {
            $evolution[] = ['mois' => $mois, 'prixMoyenDh' => round(array_sum($prix) / count($prix), 2)];
        }

        [$variation, $hausseDurable] = $this->calculerTendance($evolution);

        return new PrixEvolutionResult(
            disponible: true,
            raisonIndisponible: null,
            evolutionMensuelle: $evolution,
            variationRecentePourcentage: $variation,
            hausseDurable: $hausseDurable,
        );
    }

    /**
     * @return list<ComparaisonFournisseurResult>
     */
    public function comparerFournisseurs(int $companyId, int $productId, CarbonImmutable $dateReference): array
    {
        $lignes = $this->lignesAvecPrix($companyId, $productId, null, $dateReference);

        $parFournisseur = [];
        foreach ($lignes as $ligne) {
            $prix = $this->prixLigne($ligne);
            if ($prix === null || $ligne->purchaseOrder === null) {
                continue;
            }

            $supplierId = $ligne->purchaseOrder->supplier_id;
            $parFournisseur[$supplierId]['prix'][] = $prix;
            $parFournisseur[$supplierId]['dates'][] = CarbonImmutable::parse($ligne->purchaseOrder->date_commande)->toDateString();
        }

        if ($parFournisseur === []) {
            return [];
        }

        $noms = Supplier::whereIn('id', array_keys($parFournisseur))->pluck('nom', 'id');

        $resultats = [];
        foreach ($parFournisseur as $supplierId => $donnees) {
            sort($donnees['dates']);

            $resultats[] = new ComparaisonFournisseurResult(
                fournisseurId: $supplierId,
                fournisseurNom: $noms[$supplierId] ?? "Fournisseur #{$supplierId}",
                prixMoyenRecentDh: round(array_sum($donnees['prix']) / count($donnees['prix']), 2),
                nombreCommandes: count($donnees['prix']),
                dernierPrixLe: end($donnees['dates']) ?: null,
            );
        }

        usort($resultats, fn (ComparaisonFournisseurResult $a, ComparaisonFournisseurResult $b): int => $a->prixMoyenRecentDh <=> $b->prixMoyenRecentDh);

        return $resultats;
    }

    /**
     * The last known price paid to a given supplier for a given product —
     * used to pre-fill a new draft line's `prix_unitaire_commande` (see
     * App\Http\Controllers\StockClassificationController::accepterProposition()).
     * Prefers the received price (what was actually paid) over the ordered
     * one when both exist on the same most-recent line.
     */
    public function dernierPrixConnu(int $companyId, int $productId, int $supplierId): ?float
    {
        $ligne = PurchaseOrderLine::where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where(function ($q) {
                $q->whereNotNull('prix_unitaire_recu')->orWhereNotNull('prix_unitaire_commande');
            })
            ->whereHas('purchaseOrder', fn ($q) => $q->where('supplier_id', $supplierId))
            ->with('purchaseOrder:id,date_commande')
            ->get(['id', 'purchase_order_id', 'prix_unitaire_commande', 'prix_unitaire_recu'])
            ->sortByDesc(fn (PurchaseOrderLine $l) => $l->purchaseOrder?->date_commande)
            ->first();

        if ($ligne === null) {
            return null;
        }

        return $this->prixLigne($ligne);
    }

    private function prixLigne(PurchaseOrderLine $ligne): ?float
    {
        $prix = $ligne->prix_unitaire_recu ?? $ligne->prix_unitaire_commande;

        return $prix !== null ? (float) $prix : null;
    }

    /**
     * @return array{0: ?float, 1: bool} [variation récente %, hausse durable]
     */
    private function calculerTendance(array $evolution): array
    {
        $n = count($evolution);
        $fenetre = min(self::MOIS_FENETRE_TENDANCE, intdiv($n, 2));

        if ($fenetre < 1) {
            $ancien = $evolution[0]['prixMoyenDh'];
            $recent = $evolution[$n - 1]['prixMoyenDh'];
        } else {
            $ancienSlice = array_column(array_slice($evolution, 0, $fenetre), 'prixMoyenDh');
            $recentSlice = array_column(array_slice($evolution, -$fenetre), 'prixMoyenDh');
            $ancien = array_sum($ancienSlice) / count($ancienSlice);
            $recent = array_sum($recentSlice) / count($recentSlice);
        }

        if ($ancien <= 0.0) {
            return [null, false];
        }

        $variation = (($recent - $ancien) / $ancien) * 100.0;

        return [round($variation, 1), $variation >= self::SEUIL_HAUSSE_DURABLE_POURCENTAGE];
    }

    /**
     * @return Collection<int, PurchaseOrderLine>
     */
    private function lignesAvecPrix(int $companyId, int $productId, ?int $supplierId, CarbonImmutable $dateReference): Collection
    {
        $depuis = $dateReference->copy()->subMonths(self::MOIS_HISTORIQUE);

        return PurchaseOrderLine::where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where(function ($q) {
                $q->whereNotNull('prix_unitaire_recu')->orWhereNotNull('prix_unitaire_commande');
            })
            ->whereHas('purchaseOrder', function ($q) use ($depuis, $dateReference, $supplierId) {
                $q->whereDate('date_commande', '>=', $depuis->toDateString())
                    ->whereDate('date_commande', '<=', $dateReference->toDateString());

                if ($supplierId !== null) {
                    $q->where('supplier_id', $supplierId);
                }
            })
            ->with('purchaseOrder:id,date_commande,supplier_id')
            ->get(['id', 'purchase_order_id', 'prix_unitaire_commande', 'prix_unitaire_recu']);
    }
}
