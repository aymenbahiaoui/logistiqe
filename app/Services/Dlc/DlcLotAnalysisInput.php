<?php

namespace App\Services\Dlc;

use App\Services\Logistics\Confidence;
use DateTimeImmutable;

/**
 * Plain input DTO for DlcRiskAnalyzer::analyser() — everything it needs to
 * assess a single lot, already computed/fetched by the caller (an
 * Eloquent-aware assembler, see App\Jobs\RecalculateDlcRisk). Mirrors the
 * architectural split already used by
 * App\Services\Inventory\StockClassificationInput /
 * App\Services\Inventory\StockClassifier: the pure decision service never
 * touches Eloquent, it receives already-computed values (here, in
 * particular, `vitesseVenteRetenue` — App\Services\Logistics\
 * SalesVelocityCalculator's own output for the product this lot belongs to,
 * reused via composition, never recomputed here).
 */
final readonly class DlcLotAnalysisInput
{
    public function __construct(
        public int $stockItemId,
        public int $productId,
        public string $productDesignation,
        public float $quantiteDisponible,
        public DateTimeImmutable $dlc,
        /**
         * The product's retained sales velocity (units/day), from
         * App\Services\Logistics\SalesVelocityCalculator::calculer()
         * ->vitesseRetenue. 0.0 (not null) when the product has no recent
         * sales activity — see DlcRiskAnalyzer for the zero-velocity policy.
         */
        public float $vitesseVenteRetenue,
        public Confidence $confidenceVitesse,
        public float $prixAchat,
        public float $seuilRatioPromotion,
        public float $seuilRatioDestockage,
        public float $seuilRatioLiquidation,
    ) {}
}
