<?php

namespace App\Services\Entrepot\Support;

use App\Models\StockItem;
use Carbon\CarbonImmutable;

/**
 * Single source of truth for "when did this lot effectively enter stock",
 * used identically by App\Services\Entrepot\ReimplantationRecommender (the
 * "produits anciens -> priorité de sortie en FIFO" flag) and
 * App\Services\Entrepot\FifoController (violation detection) — both need
 * the exact same ordering to stay consistent with each other.
 *
 * ## Judgment call: `dlc` when present, else `created_at`
 *
 * The schema keeps no dedicated "date d'entrée en stock" column on
 * `stock_items` (see database/migrations/2026_09_19_035244_create_stock_
 * items_table.php). For a perishable lot, `dlc` (expiry date) is a reliable
 * PROXY for relative entry order: within the same product, a lot with an
 * earlier `dlc` was almost always received earlier too (shelf life is
 * roughly constant per product, and suppliers don't usually ship
 * out-of-order stock). For a non-perishable lot (no `dlc`), the row's
 * `created_at` timestamp is the best available proxy for when it entered
 * this system. Mixing both proxies within the same product (some lots
 * perishable-dated, some not) is an accepted approximation — there is no
 * better signal available in the current schema.
 */
final class DateEntreeLotResolver
{
    public static function resoudre(StockItem $item): CarbonImmutable
    {
        if ($item->dlc !== null) {
            return CarbonImmutable::parse($item->dlc)->startOfDay();
        }

        return CarbonImmutable::parse($item->created_at);
    }
}
