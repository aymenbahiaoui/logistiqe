<?php

namespace App\Enums;

/**
 * The scope a `sales_targets` row applies to — mirrors `forecasts.cible_type`
 * (App\Models\Forecast) exactly, with the addition of 'global' (a target for
 * the whole company, not any single gamme/marque/produit).
 */
enum SalesTargetScope: string
{
    case Global = 'global';
    case Gamme = 'gamme';
    case Marque = 'marque';
    case Produit = 'produit';

    public function label(): string
    {
        return match ($this) {
            self::Global => 'Global',
            self::Gamme => 'Gamme',
            self::Marque => 'Marque',
            self::Produit => 'Produit',
        };
    }
}
