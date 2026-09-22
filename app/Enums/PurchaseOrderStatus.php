<?php

namespace App\Enums;

/**
 * Purchase-order lifecycle, in order:
 *
 *   Brouillon -> Envoyee -> Confirmee -> PartiellementRecue -> Recue
 *                                     \-> Annulee (only before any reception)
 *
 * `Confirmee` sits between `Envoyee` and `PartiellementRecue`: the supplier
 * has acknowledged/confirmed the order but goods haven't arrived yet — see
 * App\Services\Achats\PurchaseOrderLifecycleService for the exact transition
 * rules and App\Services\Achats\PurchaseOrderReceptionService for how
 * reception moves a Confirmee (or already PartiellementRecue) order onward.
 */
enum PurchaseOrderStatus: string
{
    case Brouillon = 'brouillon';
    case Envoyee = 'envoyee';
    case Confirmee = 'confirmee';
    case PartiellementRecue = 'partiellement_recue';
    case Recue = 'recue';
    case Annulee = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Envoyee => 'Envoyée',
            self::Confirmee => 'Confirmée',
            self::PartiellementRecue => 'Partiellement reçue',
            self::Recue => 'Reçue',
            self::Annulee => 'Annulée',
        };
    }
}
