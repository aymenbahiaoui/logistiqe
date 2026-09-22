<?php

namespace App\Services\Inventory\Results;

use App\Enums\StockClassificationStatus;
use App\Services\Logistics\Confidence;
use DateTimeImmutable;

/**
 * One product's Agent Stock classification outcome, as decided by
 * App\Services\Inventory\StockClassifier.
 *
 * quantiteSuggeree / coutEstime are only ever non-null for
 * StockClassificationStatus::RisqueRupture (the only status this feature
 * attaches a costed order proposal to). fournisseurSuggereId simply mirrors
 * the product's own supplier_id (whichever status applies), so a caller
 * always has it on hand without a second query.
 */
final readonly class StockClassificationResult
{
    public function __construct(
        public StockClassificationStatus $statut,
        public string $raison,
        public string $actionRecommandee,
        public ?DateTimeImmutable $echeance,
        public ?float $quantiteSuggeree,
        public ?int $fournisseurSuggereId,
        public ?float $coutEstime,
        public Confidence $confidence,
    ) {}
}
