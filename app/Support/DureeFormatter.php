<?php

namespace App\Support;

/**
 * Small shared "Xmin"/"Xs" duration label, reused wherever a raw seconds
 * count (App\Models\PickingSession::dureeSecondes(), App\Services\Entrepot\
 * PickingStatsService averages) needs a short French display label —
 * App\Http\Controllers\DeliveryController and
 * App\Http\Controllers\RoiController.
 */
final class DureeFormatter
{
    public static function libelle(int|float|null $secondes): ?string
    {
        if ($secondes === null) {
            return null;
        }

        $secondesEntieres = (int) round($secondes);
        $minutes = intdiv($secondesEntieres, 60);

        return $minutes > 0 ? "{$minutes} min" : "{$secondesEntieres} s";
    }
}
