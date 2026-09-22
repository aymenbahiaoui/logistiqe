<?php

namespace App\Enums;

/**
 * The 4-stage escalation ladder App\Services\Dlc\DlcRiskAnalyzer places a lot
 * on, from the ratio of joursRestants (time left before DLC) to
 * joursNecessaires (time needed, at the retained sales velocity, to sell the
 * remaining quantity). Order matters: each case is strictly more urgent than
 * the one before it — see CompanySettings::forCompany() for the configurable
 * ratio thresholds that decide which stage applies.
 */
enum DlcEscalationLevel: string
{
    case VenteNormaleRenforcee = 'vente_normale_renforcee';
    case Promotion = 'promotion';
    case Destockage = 'destockage';
    case Liquidation = 'liquidation';

    public function label(): string
    {
        return match ($this) {
            self::VenteNormaleRenforcee => 'Vente normale renforcée',
            self::Promotion => 'Promotion',
            self::Destockage => 'Déstockage',
            self::Liquidation => 'Liquidation',
        };
    }

    /**
     * Ordinal rank (0 = least urgent) — used to compare two levels without
     * relying on declaration order or string comparison.
     */
    public function rang(): int
    {
        return match ($this) {
            self::VenteNormaleRenforcee => 0,
            self::Promotion => 1,
            self::Destockage => 2,
            self::Liquidation => 3,
        };
    }
}
