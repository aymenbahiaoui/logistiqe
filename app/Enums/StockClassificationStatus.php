<?php

namespace App\Enums;

/**
 * Fixed, exhaustive set of Agent Stock classification statuses. Exactly one
 * status applies to a given product at any time — see
 * App\Services\Inventory\StockClassifier for the precedence order used when
 * more than one underlying condition would otherwise apply simultaneously.
 */
enum StockClassificationStatus: string
{
    case StockNormal = 'stock_normal';
    case StockFaible = 'stock_faible';
    case RisqueRupture = 'risque_rupture';
    case Surstock = 'surstock';
    case RotationFaible = 'rotation_faible';
    case DlcProche = 'dlc_proche';

    /**
     * Human-facing status label (French), used for display (e.g. the Stock
     * page's table). The concrete, per-product recommendation itself lives
     * in StockClassificationResult::$actionRecommandee, not here.
     */
    public function label(): string
    {
        return match ($this) {
            self::StockNormal => 'Normal',
            self::StockFaible => 'Stock faible',
            self::RisqueRupture => 'Risque de rupture',
            self::Surstock => 'Surstock',
            self::RotationFaible => 'Rotation faible',
            self::DlcProche => 'DLC proche',
        };
    }

    /**
     * Generic action category for this status, per the feature spec — the
     * concrete, specific recommendation is a separate, per-product sentence
     * (StockClassificationResult::$actionRecommandee).
     */
    public function categorieAction(): string
    {
        return match ($this) {
            self::StockNormal => 'surveillance',
            self::StockFaible => 'alerte',
            self::RisqueRupture => 'proposition de commande chiffrée',
            self::Surstock => 'réduction des prochains achats',
            self::RotationFaible => 'action commerciale recommandée',
            self::DlcProche => 'déstockage recommandé',
        };
    }
}
