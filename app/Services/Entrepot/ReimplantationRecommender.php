<?php

namespace App\Services\Entrepot;

use App\Enums\StorageZoneType;
use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockItem;
use App\Models\StorageZone;
use App\Services\Entrepot\Results\ReimplantationRecommendation;
use App\Services\Entrepot\Support\DateEntreeLotResolver;
use App\Services\Logistics\RotationCalculator;
use App\Services\Logistics\SalesVelocityCalculator;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Collection;

/**
 * "Standard" (no WMS, no digital bin mapping) re-slotting recommender for
 * Agent Entrepôt — zone-level only (see docs/roadmap-technique.md for the
 * bin/location-level extension this deliberately leaves for later).
 *
 * Composes App\Services\Logistics\RotationCalculator (ABC classification)
 * and App\Services\Logistics\SalesVelocityCalculator EXACTLY as already
 * computed elsewhere — never reimplementing their math (per this task's
 * constraint) — but, unlike those two pure calculators, this class DOES
 * touch Eloquent itself to assemble their inputs from the current zone/lot
 * state. This mirrors the split App\Jobs\RecalculateStockClassification
 * already uses between Eloquent-assembly and pure calculation, with one
 * difference: that job is a queued, Eloquent-writing job, while this class
 * is called synchronously and read-only, straight from
 * App\Http\Controllers\StorageZoneController's Inertia::defer() closure (a
 * plain calculator invoked per-request, not a background recompute), so it
 * is a plain service rather than a Job.
 *
 * ## `priorite` convention (judgment call)
 *
 * `storage_zones.priorite` carries no documented semantics beyond being an
 * integer (see App\Models\StorageZone / its migration). This class adopts
 * the same convention App\Http\Controllers\StorageZoneController::index()
 * already uses for display (`orderBy('priorite')` ascending, lowest first):
 * **the LOWEST `priorite` value denotes the HIGHEST-priority zone.** Among
 * several zones of the same `type`, the "best-fit" one for a recommendation
 * is therefore the one with the lowest `priorite` (ties broken by lowest
 * `id`, for determinism).
 *
 * ## Zone-fit rules
 *
 * - Classe A (ABC, see RotationCalculator) product NOT currently stored in
 *   the single best-fit `picking` zone (whether it's in no picking zone at
 *   all, or in a picking zone that isn't the top-priority one when several
 *   exist) -> recommend moving to that best-fit `picking` zone.
 * - Classe C product whose "zone principale" (see below) is a `picking`
 *   zone -> recommend moving to the best-fit `reserve` zone.
 * - Anything else (classe B, classe A already optimally placed, classe C
 *   not in picking) -> no zone-fit recommendation.
 *
 * "Zone principale" of a product = among the zones its stock items
 * currently sit in, the one holding the LARGEST summed
 * `quantite_disponible` for that product (ties -> lowest zone id) — a
 * product split across several zones is judged by where most of its stock
 * actually is.
 *
 * ## FIFO-priority flag (judgment call on the exact threshold)
 *
 * For the product's oldest lot still holding stock (entry date via
 * DateEntreeLotResolver, same dlc-or-created_at proxy used by
 * FifoController), compare how long it has been sitting (`ageJours`) to how
 * long its remaining quantity would take to sell at the product's current
 * sales velocity (SalesVelocityCalculator::vitesseRetenue):
 *  - if the velocity is 0 (nothing sold recently): flag when `ageJours` is
 *    at least SEUIL_AGE_SANS_VENTE_JOURS (30) — it has been sitting a full
 *    month with no sign of moving at all.
 *  - if the velocity is > 0: flag when `ageJours` exceeds
 *    MULTIPLICATEUR_COUVERTURE (2) times the number of days its remaining
 *    quantity should take to clear at that pace — i.e. it has been sitting
 *    at least twice as long as its own current sales pace would justify,
 *    a concrete sign it is aging faster than it is turning over.
 * These thresholds are a judgment call (no existing calculator in this
 * codebase defines an "aging" threshold); they are deliberately
 * conservative to avoid flooding the list with borderline cases.
 *
 * ## Ranking (`impactScore`, judgment call)
 *
 * The final list is sorted by `impactScore` descending:
 *  - 'reimplantation' (A -> picking): `impactScore` = the product's CA
 *    contribution % (RotationResult::contributionCaPourcentage) — a bigger
 *    revenue share means optimal placement matters more.
 *  - 'reimplantation' (C -> reserve): `impactScore` = the value currently
 *    immobilized in prime picking space (`totalStockDisponible × prix_achat`)
 *    — freeing more value-dense picking space first.
 *  - 'fifo_prioritaire': `impactScore` = the aging lot's own value at risk
 *    (`quantite_disponible × prix_achat`).
 * These three are different units used purely as a relative-priority proxy
 * within a single combined list, not a directly comparable business figure
 * — documented here rather than silently conflated.
 */
final class ReimplantationRecommender
{
    private const HISTORIQUE_JOURS = 400;

    private const SEUIL_AGE_SANS_VENTE_JOURS = 30;

    private const MULTIPLICATEUR_COUVERTURE = 2.0;

    public function __construct(
        private readonly RotationCalculator $rotationCalculator,
        private readonly SalesVelocityCalculator $velocityCalculator,
    ) {}

    /**
     * @return ReimplantationRecommendation[]
     */
    public function recommander(Company $company): array
    {
        $produits = Product::where('company_id', $company->id)
            ->where('actif', true)
            ->with(['stockItems.storageZone'])
            ->get()
            ->filter(fn (Product $produit): bool => $produit->stockItems->isNotEmpty())
            ->values();

        if ($produits->isEmpty()) {
            return [];
        }

        $rotationParProduit = $this->rotationCalculator->calculer($this->donneesRotation($produits));

        $zones = StorageZone::where('company_id', $company->id)->get();
        $meilleurePicking = $this->meilleureZone($zones, StorageZoneType::Picking);
        $meilleureReserve = $this->meilleureZone($zones, StorageZoneType::Reserve);

        $dateReference = CarbonImmutable::now()->startOfDay();

        $recommandations = [];

        foreach ($produits as $produit) {
            $rotation = $rotationParProduit[(string) $produit->id] ?? null;
            $zonePrincipale = $this->zonePrincipale($produit);

            if ($rotation !== null && $zonePrincipale !== null) {
                $recommandation = $this->recommandationZoneFit(
                    $produit,
                    $rotation->classeABC,
                    $rotation->contributionCaPourcentage,
                    $zonePrincipale,
                    $meilleurePicking,
                    $meilleureReserve,
                );

                if ($recommandation !== null) {
                    $recommandations[] = $recommandation;
                }
            }

            $vitesse = $this->velocityCalculator->calculer(
                $this->historiqueVentes($company->id, $produit->id, $dateReference),
                $dateReference,
            );

            $recommandationFifo = $this->recommandationFifo($produit, $vitesse->vitesseRetenue, $dateReference);

            if ($recommandationFifo !== null) {
                $recommandations[] = $recommandationFifo;
            }
        }

        usort($recommandations, static fn (ReimplantationRecommendation $a, ReimplantationRecommendation $b): int => $b->impactScore <=> $a->impactScore);

        return $recommandations;
    }

    private function recommandationZoneFit(
        Product $produit,
        string $classeAbc,
        float $contributionCaPourcentage,
        StorageZone $zonePrincipale,
        ?StorageZone $meilleurePicking,
        ?StorageZone $meilleureReserve,
    ): ?ReimplantationRecommendation {
        if ($classeAbc === 'A' && $meilleurePicking !== null && $zonePrincipale->id !== $meilleurePicking->id) {
            return new ReimplantationRecommendation(
                type: 'reimplantation',
                productId: $produit->id,
                productReference: $produit->reference,
                productDesignation: $produit->designation,
                zoneActuelleId: $zonePrincipale->id,
                zoneActuelleNom: $zonePrincipale->nom,
                zoneRecommandeeId: $meilleurePicking->id,
                zoneRecommandeeNom: $meilleurePicking->nom,
                explication: sprintf(
                    'Ce produit représente %s%% du chiffre d\'affaires du portefeuille (classe A, forte rotation) : '.
                        'le rapprocher de la zone de picking « %s » réduit le temps de préparation des commandes.',
                    number_format($contributionCaPourcentage, 1),
                    $meilleurePicking->nom,
                ),
                impactScore: $contributionCaPourcentage,
            );
        }

        if ($classeAbc === 'C' && $zonePrincipale->type === StorageZoneType::Picking && $meilleureReserve !== null && $zonePrincipale->id !== $meilleureReserve->id) {
            $valeurImmobilisee = (float) $produit->totalStockDisponible() * (float) $produit->prix_achat;

            return new ReimplantationRecommendation(
                type: 'reimplantation',
                productId: $produit->id,
                productReference: $produit->reference,
                productDesignation: $produit->designation,
                zoneActuelleId: $zonePrincipale->id,
                zoneActuelleNom: $zonePrincipale->nom,
                zoneRecommandeeId: $meilleureReserve->id,
                zoneRecommandeeNom: $meilleureReserve->nom,
                explication: sprintf(
                    'Ce produit tourne lentement (classe C, faible rotation) mais occupe de l\'espace en zone de picking « %s » : '.
                        'le déplacer vers la réserve « %s » libère cet espace pour des produits à forte rotation.',
                    $zonePrincipale->nom,
                    $meilleureReserve->nom,
                ),
                impactScore: $valeurImmobilisee,
            );
        }

        return null;
    }

    private function recommandationFifo(Product $produit, float $vitesseRetenue, CarbonImmutable $dateReference): ?ReimplantationRecommendation
    {
        $lotsActifs = $produit->stockItems->filter(fn (StockItem $item): bool => (float) $item->quantite_disponible > 0.0);

        if ($lotsActifs->isEmpty()) {
            return null;
        }

        $lotLePlusAncien = $lotsActifs->sortBy(fn (StockItem $item) => DateEntreeLotResolver::resoudre($item)->timestamp)->first();
        $dateEntree = DateEntreeLotResolver::resoudre($lotLePlusAncien);
        $ageJours = $dateEntree->diffInDays($dateReference);

        $quantite = (float) $lotLePlusAncien->quantite_disponible;
        $joursCouvertureAttendue = $vitesseRetenue > 0.0 ? $quantite / $vitesseRetenue : null;

        $signale = $joursCouvertureAttendue === null
            ? $ageJours >= self::SEUIL_AGE_SANS_VENTE_JOURS
            : $ageJours > $joursCouvertureAttendue * self::MULTIPLICATEUR_COUVERTURE;

        if (! $signale) {
            return null;
        }

        $zoneActuelle = $lotLePlusAncien->storageZone;
        $valeurARisque = $quantite * (float) $produit->prix_achat;

        $explicationCouverture = $joursCouvertureAttendue === null
            ? 'sa vitesse de vente actuelle est quasi nulle'
            : sprintf('sa vitesse de vente actuelle ne justifierait qu\'environ %s jour(s) d\'écoulement', number_format($joursCouvertureAttendue, 0));

        return new ReimplantationRecommendation(
            type: 'fifo_prioritaire',
            productId: $produit->id,
            productReference: $produit->reference,
            productDesignation: $produit->designation,
            zoneActuelleId: $zoneActuelle?->id,
            zoneActuelleNom: $zoneActuelle?->nom,
            zoneRecommandeeId: null,
            zoneRecommandeeNom: null,
            explication: sprintf(
                'Le lot le plus ancien de ce produit est en stock depuis %d jour(s) alors que %s : '.
                    'le sortir en priorité (FIFO) limite le risque de perte.',
                $ageJours,
                $explicationCouverture,
            ),
            impactScore: $valeurARisque,
        );
    }

    /**
     * @param  Collection<int, Product>  $produits
     * @return array<string, array{chiffreAffaires: float, stockMoyen: float, coutMoyenUnitaire: float}>
     */
    private function donneesRotation(Collection $produits): array
    {
        $depuis = CarbonImmutable::now()->subDays(self::HISTORIQUE_JOURS)->toDateString();
        $productIds = $produits->pluck('id');

        $chiffreAffairesParProduit = Sale::whereIn('product_id', $productIds)
            ->where('date_vente', '>=', $depuis)
            ->selectRaw('product_id, SUM(montant) as total')
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        $donnees = [];

        foreach ($produits as $produit) {
            $donnees[(string) $produit->id] = [
                'chiffreAffaires' => (float) ($chiffreAffairesParProduit[$produit->id] ?? 0.0),
                'stockMoyen' => (float) $produit->totalStockDisponible(),
                'coutMoyenUnitaire' => (float) $produit->prix_achat,
            ];
        }

        return $donnees;
    }

    /**
     * @return array<array{date: DateTimeImmutable, quantite: float}>
     */
    private function historiqueVentes(int $companyId, int $productId, CarbonImmutable $dateReference): array
    {
        $depuis = $dateReference->subDays(self::HISTORIQUE_JOURS)->toDateString();

        return Sale::where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('date_vente', '>=', $depuis)
            ->select('date_vente', 'quantite')
            ->get()
            ->map(static fn (Sale $vente): array => [
                'date' => new DateTimeImmutable($vente->date_vente->format('Y-m-d')),
                'quantite' => (float) $vente->quantite,
            ])
            ->all();
    }

    /**
     * The zone (among the ones this product's stock items sit in) holding
     * the largest summed `quantite_disponible` for it — see class docblock.
     */
    private function zonePrincipale(Product $produit): ?StorageZone
    {
        $parZone = $produit->stockItems
            ->filter(fn (StockItem $item): bool => $item->storageZone !== null)
            ->groupBy('storage_zone_id')
            ->map(fn (Collection $items): float => (float) $items->sum('quantite_disponible'));

        if ($parZone->isEmpty()) {
            return null;
        }

        $meilleureQuantite = $parZone->max();
        $zoneId = $parZone->filter(fn (float $q): bool => $q === $meilleureQuantite)->keys()->sort()->first();

        return $produit->stockItems->firstWhere('storage_zone_id', $zoneId)?->storageZone;
    }

    /**
     * The best-fit zone of a given type — lowest `priorite`, ties broken by
     * lowest `id` (see class docblock's `priorite` convention).
     *
     * @param  Collection<int, StorageZone>  $zones
     */
    private function meilleureZone(Collection $zones, StorageZoneType $type): ?StorageZone
    {
        return $zones->filter(fn (StorageZone $zone): bool => $zone->type === $type)
            ->sort(fn (StorageZone $a, StorageZone $b): int => [$a->priorite, $a->id] <=> [$b->priorite, $b->id])
            ->first();
    }
}
