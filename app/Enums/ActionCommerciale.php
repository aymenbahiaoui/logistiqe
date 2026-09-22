<?php

namespace App\Enums;

/**
 * The five commercial actions the business plan §5 names, chosen by
 * App\Services\Commercial\CommercialActionRecommender.
 */
enum ActionCommerciale: string
{
    case ReductionTarifaire = 'reduction_tarifaire';
    case LotPromotionnel = 'lot_promotionnel';
    case AnimationCommerciale = 'animation_commerciale';
    case RelanceClients = 'relance_clients';
    case Liquidation = 'liquidation';

    public function label(): string
    {
        return match ($this) {
            self::ReductionTarifaire => 'Réduction tarifaire',
            self::LotPromotionnel => 'Lot promotionnel',
            self::AnimationCommerciale => 'Animation commerciale',
            self::RelanceClients => 'Relance clients',
            self::Liquidation => 'Liquidation',
        };
    }

    /**
     * Whether this action spends discount margin / promotional budget —
     * used by CommercialActionRecommender to decide which actions are
     * subject to the marge minimale / remise maximale / budget promotionnel
     * constraints (Prompt 20 §4) and which are always free to propose
     * (Animation, Relance).
     */
    public function estPayante(): bool
    {
        return match ($this) {
            self::ReductionTarifaire, self::LotPromotionnel, self::Liquidation => true,
            self::AnimationCommerciale, self::RelanceClients => false,
        };
    }
}
