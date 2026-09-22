<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'vehicle_id',
        'storage_zone_id',
        'date_livraison',
        'ordre_tournee',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'date_livraison' => 'date',
            'ordre_tournee' => 'integer',
            'statut' => DeliveryStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Vehicle, Delivery>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsTo<StorageZone, Delivery>
     */
    public function storageZone(): BelongsTo
    {
        return $this->belongsTo(StorageZone::class);
    }

    /**
     * @return HasMany<DeliveryLine, Delivery>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(DeliveryLine::class);
    }

    /**
     * @return HasMany<PickingSession, Delivery>
     */
    public function pickingSessions(): HasMany
    {
        return $this->hasMany(PickingSession::class);
    }
}
