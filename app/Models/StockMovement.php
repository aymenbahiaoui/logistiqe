<?php

namespace App\Models;

use App\Enums\MovementType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'product_id',
        'stock_item_id',
        'type',
        'quantite',
        'motif',
        'date_mouvement',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'quantite' => 'decimal:3',
            'date_mouvement' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, StockMovement>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The exact lot this movement drew from/into, when known. Only ever set
     * on a `sortie` movement in practice today (see
     * App\Services\Entrepot\FifoController) — nullable because most
     * existing code paths that create movements don't (yet) select a
     * specific lot.
     *
     * @return BelongsTo<StockItem, StockMovement>
     */
    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }
}
