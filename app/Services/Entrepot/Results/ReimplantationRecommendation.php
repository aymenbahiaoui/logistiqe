<?php

namespace App\Services\Entrepot\Results;

/**
 * One re-slotting suggestion produced by
 * App\Services\Entrepot\ReimplantationRecommender — never an anonymous
 * array, per CLAUDE.md.
 *
 * `type` distinguishes the two kinds of suggestion the mission asks for:
 *  - 'reimplantation': move the product from `zoneActuelleNom` to
 *    `zoneRecommandeeNom` (both set).
 *  - 'fifo_prioritaire': no zone move is suggested (`zoneRecommandeeId`/
 *    `zoneRecommandeeNom` are null) — this product's oldest lot should
 *    simply be prioritized for the next exits, wherever it currently sits.
 *
 * `impactScore` drives the list's sort order (see the recommender's
 * docblock for exactly what it means per `type` — the two are different
 * units used only as a relative-priority proxy, not a directly comparable
 * business figure).
 */
final readonly class ReimplantationRecommendation
{
    public function __construct(
        public string $type,
        public int $productId,
        public string $productReference,
        public string $productDesignation,
        public ?int $zoneActuelleId,
        public ?string $zoneActuelleNom,
        public ?int $zoneRecommandeeId,
        public ?string $zoneRecommandeeNom,
        public string $explication,
        public float $impactScore,
    ) {}
}
