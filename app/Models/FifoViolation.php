<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One detected FIFO violation — see App\Services\Entrepot\FifoController for
 * the detection logic and the migration's docblock for why this table is
 * append-only (a violation is a historical fact, never recomputed away).
 */
class FifoViolation extends Model
{
    use BelongsToCompany;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'product_id',
        'stock_movement_id',
        'stock_item_id',
        'lot_plus_ancien_stock_item_id',
        'quantite_restante_lot_plus_ancien',
        'detectee_le',
    ];

    protected function casts(): array
    {
        return [
            'quantite_restante_lot_plus_ancien' => 'decimal:3',
            'detectee_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, FifoViolation>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<StockMovement, FifoViolation>
     */
    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class);
    }

    /**
     * The lot that was (wrongly) picked first.
     *
     * @return BelongsTo<StockItem, FifoViolation>
     */
    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }

    /**
     * The older lot that should have been picked instead.
     *
     * @return BelongsTo<StockItem, FifoViolation>
     */
    public function lotPlusAncien(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'lot_plus_ancien_stock_item_id');
    }
}
