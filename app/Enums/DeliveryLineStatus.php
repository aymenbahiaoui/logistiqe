<?php

namespace App\Enums;

/**
 * Tracking status of a single `DeliveryLine` (one stop/sale within a
 * `Delivery`). Replaces the previously loose, unenforced `statut` string
 * column (see database/migrations/2026_09_19_035347_create_delivery_lines_table.php
 * and the seeder, which wrote arbitrary values 'en_attente'/'livree'/
 * 'echouee' with no validation anywhere).
 *
 * `EnAttente` is the "not yet attempted" default state that already existed
 * informally in the seeded data (as the string 'en_attente') — kept as-is.
 * The seeder's third value, 'echouee' ("failed"), is folded into `NonLivree`
 * by this feature's migration (see add_tracking_columns_to_delivery_lines_table),
 * since "échouée"/"non livrée" describe the same real-world outcome and the
 * mission's tracking model only asks for livrée/non livrée/reportée.
 */
enum DeliveryLineStatus: string
{
    case EnAttente = 'en_attente';
    case Livree = 'livree';
    case NonLivree = 'non_livree';
    case Reportee = 'reportee';

    /**
     * Business rule: a `motif` is mandatory to explain why a stop was NOT
     * completed as planned (non livrée) or was pushed to another day
     * (reportée) — never required for the default "not yet attempted" state
     * nor for a successful delivery.
     */
    public function motifRequis(): bool
    {
        return match ($this) {
            self::NonLivree, self::Reportee => true,
            self::EnAttente, self::Livree => false,
        };
    }
}
