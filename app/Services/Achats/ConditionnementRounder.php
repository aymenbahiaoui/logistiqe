<?php

namespace App\Services\Achats;

/**
 * Phase 2 §2 — rounds an ordered quantity up to the next multiple of a
 * product's packaging constraint (colis/palette), when one is configured.
 * Pure PHP, no Eloquent: the caller passes the plain float already read from
 * `products.conditionnement_multiple`.
 */
final class ConditionnementRounder
{
    public function arrondir(float $quantite, ?float $conditionnementMultiple): float
    {
        if ($conditionnementMultiple === null || $conditionnementMultiple <= 0.0) {
            return $quantite;
        }

        if ($quantite <= 0.0) {
            return $quantite;
        }

        return round(ceil($quantite / $conditionnementMultiple) * $conditionnementMultiple, 3);
    }
}
