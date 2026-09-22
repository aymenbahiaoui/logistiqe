<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'nom',
        'contact',
        'delai_annonce_jours',
        'conditions_paiement',
        'montant_minimum_commande',
        'quantite_minimum_commande',
        'franco_de_port_dh',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
            'delai_annonce_jours' => 'integer',
            'montant_minimum_commande' => 'decimal:2',
            'quantite_minimum_commande' => 'decimal:3',
            'franco_de_port_dh' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Product, Supplier>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<PurchaseOrder, Supplier>
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
