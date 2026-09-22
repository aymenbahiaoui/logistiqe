<?php

namespace App\Services\Inventory;

use App\Services\Forecasting\Results\StockoutRiskResult;
use App\Services\Logistics\Results\ReorderPointResult;
use App\Services\Logistics\Results\RotationResult;
use App\Services\Logistics\Results\StockCoverageResult;

/**
 * Plain input DTO for StockClassifier::classer() — everything it needs to
 * decide a single product's classification, already computed by the caller
 * (an Eloquent-aware assembler, see App\Jobs\RecalculateStockClassification)
 * via the existing App\Services\Logistics / App\Services\Forecasting
 * calculators, reused via composition and never re-implemented here.
 */
final readonly class StockClassificationInput
{
    public function __construct(
        public float $stockDisponible,
        public StockCoverageResult $couverture,
        public ReorderPointResult $pointDeCommande,
        public RotationResult $rotation,
        public StockoutRiskResult $risqueRupture,
        /**
         * Days from the reference date to the NEAREST upcoming DLC among
         * this product's stock items (the worst-case lot triggers the whole
         * reference — see StockClassifier). Null when the product has no
         * stock item with a non-null `dlc` (e.g. a non-perishable product).
         * Can be negative when a lot's DLC has already passed.
         */
        public ?int $joursAvantDlcLaPlusProche,
        public ?int $supplierId,
        public float $prixAchat,
        public int $seuilStockFaibleJoursCouverture,
        public int $seuilSurstockJoursCouverture,
        public int $seuilDlcJoursAvantPeremption,
        public string $rotationFaibleClasseAbc,
    ) {}
}
