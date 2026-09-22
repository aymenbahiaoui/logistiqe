<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'reference',
        'designation',
        'gamme',
        'marque',
        'unite',
        'conditionnement_multiple',
        'prix_achat',
        'prix_vente',
        'supplier_id',
        'actif',
        'perissable',
        'duree_vie_jours',
    ];

    protected function casts(): array
    {
        return [
            'conditionnement_multiple' => 'decimal:3',
            'prix_achat' => 'decimal:2',
            'prix_vente' => 'decimal:2',
            'actif' => 'boolean',
            'perissable' => 'boolean',
            'duree_vie_jours' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Supplier, Product>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return HasMany<StockItem, Product>
     */
    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class);
    }

    /**
     * @return HasMany<StockMovement, Product>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasMany<Sale, Product>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * @return HasMany<PurchaseOrderLine, Product>
     */
    public function purchaseOrderLines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }

    /**
     * The CURRENT Agent Stock classification for this product (upsert-latest
     * — see App\Models\StockClassification).
     *
     * @return HasOne<StockClassification, Product>
     */
    public function stockClassification(): HasOne
    {
        return $this->hasOne(StockClassification::class);
    }

    /**
     * Business rule: the total available quantity for this product, summed
     * across every storage zone it sits in.
     */
    public function totalStockDisponible(): string
    {
        return (string) $this->stockItems()->sum('quantite_disponible');
    }
}
