<?php

namespace App\Services\Commercial\Results;

use App\Enums\ActionCommerciale;
use DateTimeInterface;

/**
 * Output of App\Services\Commercial\CommercialActionRecommender::recommander().
 *
 * `remiseProposeePourcentage` is only non-null for a discount-based action
 * (ReductionTarifaire/LotPromotionnel), already clamped to never cross the
 * company's marge minimale or remise maximale (see the recommender).
 * `contrainteAppliquee` explains WHY, in French, whenever a constraint
 * changed the outcome (a discount was capped, or the promotional budget was
 * exhausted and the recommender switched to a free action) — null when no
 * constraint was in play.
 */
final readonly class RecommandationCommercialeResult
{
    /**
     * @param  list<ClientEnRupture>  $clientsARelancer
     */
    public function __construct(
        public ActionCommerciale $action,
        public string $raison,
        public float $impactEstimeDh,
        public ?DateTimeInterface $echeance,
        public ?float $remiseProposeePourcentage,
        public ?string $contrainteAppliquee,
        public array $clientsARelancer = [],
    ) {}
}
