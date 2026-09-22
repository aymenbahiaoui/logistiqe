<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'date_vente',
        'product_id',
        'customer_id',
        'quantite',
        'montant',
        'ville',
        'zone',
        'canal',
    ];

    protected function casts(): array
    {
        return [
            'date_vente' => 'date',
            'quantite' => 'decimal:3',
            'montant' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Product, Sale>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Customer, Sale>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<DeliveryLine, Sale>
     */
    public function deliveryLines(): HasMany
    {
        return $this->hasMany(DeliveryLine::class);
    }
}
