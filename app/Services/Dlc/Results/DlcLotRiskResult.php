<?php

namespace App\Services\Dlc\Results;

use App\Enums\DlcEscalationLevel;
use App\Services\Logistics\Confidence;

/**
 * One lot's DLC-risk analysis, as computed by App\Services\Dlc\DlcRiskAnalyzer.
 *
 * `joursNecessaires`/`ratio` are null exactly when the product's retained
 * sales velocity is 0.0 — see DlcRiskAnalyzer's docblock for why that is
 * treated as "jamais" (never sells out in time) rather than a divide-by-zero
 * error, and forced to the most severe escalation level.
 */
final readonly class DlcLotRiskResult
{
    public function __construct(
        public int $stockItemId,
        public int $productId,
        public string $productDesignation,
        public int $joursRestants,
        public ?float $joursNecessaires,
        public ?float $ratio,
        public DlcEscalationLevel $niveauEscalade,
        public float $quantiteNonEcoulee,
        public float $valeurARisque,
        public Confidence $confidence,
        public string $explication,
        public string $actionRecommandee,
    ) {}
}
