<?php

namespace App\Services\Entrepot;

use App\Enums\MovementType;
use App\Models\FifoViolation;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Services\Entrepot\Support\DateEntreeLotResolver;
use Carbon\CarbonImmutable;

/**
 * FIFO compliance check for a single `sortie` (stock-out) movement.
 *
 * ## What counts as a violation
 *
 * Given a `sortie` movement that names the exact lot (`stock_item_id`) it
 * drew from, this looks for any OTHER StockItem of the SAME product (and
 * SAME company) that:
 *   1. has an older entry date than the lot that was actually picked (see
 *      App\Services\Entrepot\Support\DateEntreeLotResolver for the
 *      dlc-or-created_at proxy), AND
 *   2. still has `quantite_disponible > 0` — checked at the moment this
 *      movement is recorded (there is no historical daily snapshot of
 *      `quantite_disponible` in this schema, so "at the time of this
 *      movement" is necessarily read as "right now, as the movement is
 *      being created" — the synchronous observer wiring below makes this
 *      exact, since the check runs in the very same request/transaction
 *      that inserts the movement, before any later movement can change
 *      another lot's quantity).
 *
 * A tie (an older lot with the exact same entry-date proxy) is NOT a
 * violation — only a STRICTLY older lot counts; this avoids flagging
 * two same-day, same-expiry lots as a violation of each other.
 *
 * Detecting one persists a single App\Models\FifoViolation row (see that
 * model / its migration for why this table is append-only), keyed
 * uniquely by `stock_movement_id` so re-processing the same movement
 * never creates a duplicate. Returns the (fresh-or-existing) violation,
 * or null when this movement is not FIFO-checkable or is compliant.
 */
final class FifoController
{
    public function verifier(StockMovement $movement): ?FifoViolation
    {
        if ($movement->type !== MovementType::Sortie || $movement->stock_item_id === null) {
            return null;
        }

        $lotSorti = $movement->stockItem ?? StockItem::find($movement->stock_item_id);

        if ($lotSorti === null) {
            return null;
        }

        $dateEntreeLotSorti = DateEntreeLotResolver::resoudre($lotSorti);

        $lotPlusAncien = StockItem::where('company_id', $movement->company_id)
            ->where('product_id', $movement->product_id)
            ->where('id', '!=', $lotSorti->id)
            ->where('quantite_disponible', '>', 0)
            ->get()
            ->filter(fn (StockItem $candidat): bool => DateEntreeLotResolver::resoudre($candidat)->lt($dateEntreeLotSorti))
            ->sortBy(fn (StockItem $candidat) => DateEntreeLotResolver::resoudre($candidat)->timestamp)
            ->first();

        if ($lotPlusAncien === null) {
            return null;
        }

        return FifoViolation::updateOrCreate(
            ['stock_movement_id' => $movement->id],
            [
                'company_id' => $movement->company_id,
                'product_id' => $movement->product_id,
                'stock_item_id' => $lotSorti->id,
                'lot_plus_ancien_stock_item_id' => $lotPlusAncien->id,
                'quantite_restante_lot_plus_ancien' => $lotPlusAncien->quantite_disponible,
                'detectee_le' => CarbonImmutable::now(),
            ],
        );
    }
}
