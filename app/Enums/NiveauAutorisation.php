<?php

namespace App\Enums;

/**
 * Business plan §5 "niveaux d'autorisation" — the minimum App\Enums\Role a
 * user must hold to validate a proposed remise (see
 * App\Services\Commercial\AutorisationPolicy). Operator is deliberately NOT
 * a case here: "no restriction" is represented by a null
 * NiveauAutorisation, not by an Operator case, since any role (including
 * Operator) can act when nothing is required.
 */
enum NiveauAutorisation: string
{
    case Manager = 'manager';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Manager',
            self::Owner => 'Owner',
        };
    }
}
