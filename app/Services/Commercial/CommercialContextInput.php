<?php

namespace App\Services\Commercial;

use App\Enums\DlcEscalationLevel;
use App\Services\Commercial\Results\CustomerChurnResult;

/**
 * Everything App\Services\Commercial\CommercialActionRecommender needs to
 * choose an action for one scope, as plain values — the caller
 * (App\Console\Commands\AnalyzeSalesUnderperformanceCommand) resolves every
 * signal from persisted data (StockClassification, DlcRiskAssessment,
 * StockItem/SalesVelocityCalculator, Product margins, Sale history) so this
 * stays pure PHP, no Eloquent.
 */
final readonly class CommercialContextInput
{
    public function __construct(
        // Null when this scope has no perishable lot at risk at all — see
        // App\Models\DlcRiskAssessment. The single MOST URGENT level across
        // every lot of this scope, when several exist.
        public ?DlcEscalationLevel $niveauDlcLePlusUrgent,
        // True when Agent Stock's own classification already flagged this
        // scope as StockClassificationStatus::RotationFaible.
        public bool $rotationQuasiNulle,
        public ?float $couvertureJours,
        public ?float $margeActuellePourcentage,
        // How many OTHER products in the same gamme are also currently
        // flagged as declining (by this same analysis run) — the signal for
        // "plusieurs références d'une même gamme en baisse".
        public int $referencesGammeEnBaisseCount,
        public ?string $zoneConcentreeEnBaisse,
        public ?string $canalConcentreEnBaisse,
        public CustomerChurnResult $churn,
        // Used to size the "réduction tarifaire" impact/proposal.
        public float $montantRealiseePeriodeDh,
        // Current stock value at cost (quantité disponible × prix d'achat) —
        // used to size the "liquidation" impact. Deliberately NOT
        // montantRealiseePeriodeDh: a product recommended for liquidation
        // typically has near-zero recent sales (that's often WHY it's being
        // liquidated), so period revenue would misleadingly read as "0 DH
        // at risk" for exactly the situation where stock is most at risk.
        public float $valeurStockDisponibleDh = 0.0,
    ) {}
}
