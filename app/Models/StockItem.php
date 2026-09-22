<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockItem extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'product_id',
        'storage_zone_id',
        'quantite_disponible',
        'quantite_reservee',
        'lot',
        'dlc',
        'perte_dlc_constatee_le',
    ];

    protected function casts(): array
    {
        return [
            'quantite_disponible' => 'decimal:3',
            'quantite_reservee' => 'decimal:3',
            'dlc' => 'date',
            // See App\Jobs\DetectDlcLosses and the migration that added this
            // column for the dedup mechanism this timestamp implements.
            'perte_dlc_constatee_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, StockItem>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<StorageZone, StockItem>
     */
    public function storageZone(): BelongsTo
    {
        return $this->belongsTo(StorageZone::class);
    }
}
