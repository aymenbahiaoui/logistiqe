<?php

namespace App\Models;

use App\Enums\DeliveryLineStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryLine extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'delivery_id',
        'customer_id',
        'sale_id',
        'ordre',
        'statut',
        'motif',
    ];

    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
            'statut' => DeliveryLineStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Delivery, DeliveryLine>
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    /**
     * @return BelongsTo<Customer, DeliveryLine>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Sale, DeliveryLine>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
