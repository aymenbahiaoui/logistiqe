<?php

namespace App\Models;

use App\Enums\StorageZoneType;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorageZone extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'nom',
        'type',
        'priorite',
    ];

    protected function casts(): array
    {
        return [
            'type' => StorageZoneType::class,
            'priorite' => 'integer',
        ];
    }

    /**
     * @return HasMany<StockItem, StorageZone>
     */
    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class);
    }

    /**
     * @return HasMany<Delivery, StorageZone>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }
}
