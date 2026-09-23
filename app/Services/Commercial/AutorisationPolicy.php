<?php

namespace App\Services\Commercial;

use App\Enums\NiveauAutorisation;
use App\Enums\Role;

/**
 * Business plan §5 "niveaux d'autorisation" — pure calculator deciding which
 * App\Enums\Role, at minimum, must validate a proposed remise (see
 * App\Http\Controllers\AlertController::valider()), and whether a given role
 * clears that bar. Thresholds are company-configurable
 * (App\Models\CompanySettings::seuil_remise_autorisation_manager_pourcentage/
 * ..._owner_pourcentage) — never hardcoded, per the project's existing
 * settings convention.
 */
final class AutorisationPolicy
{
    /** @var array<string, int> */
    private const RANG = [
        'operator' => 0,
        'manager' => 1,
        'owner' => 2,
    ];

    public function niveauRequis(float $remisePourcentage, float $seuilManagerPourcentage, float $seuilOwnerPourcentage): ?NiveauAutorisation
    {
        if ($remisePourcentage >= $seuilOwnerPourcentage) {
            return NiveauAutorisation::Owner;
        }

        if ($remisePourcentage >= $seuilManagerPourcentage) {
            return NiveauAutorisation::Manager;
        }

        return null;
    }

    public function peutValider(Role $role, ?NiveauAutorisation $niveauRequis): bool
    {
        if ($niveauRequis === null) {
            return true;
        }

        return self::RANG[$role->value] >= self::RANG[$niveauRequis->value];
    }
}
