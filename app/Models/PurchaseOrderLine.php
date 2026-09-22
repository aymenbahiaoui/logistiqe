<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderLine extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'purchase_order_id',
        'product_id',
        'quantite_commandee',
        'quantite_recue',
        'incident',
        'motif_incident',
        'prix_unitaire_commande',
        'prix_unitaire_recu',
        'remise_pourcentage',
    ];

    protected function casts(): array
    {
        return [
            'quantite_commandee' => 'decimal:3',
            'quantite_recue' => 'decimal:3',
            'incident' => 'boolean',
            'prix_unitaire_commande' => 'decimal:2',
            'prix_unitaire_recu' => 'decimal:2',
            'remise_pourcentage' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<PurchaseOrder, PurchaseOrderLine>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /**
     * @return BelongsTo<Product, PurchaseOrderLine>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Business rule: the remaining quantity still to be received on this
     * line (never negative, even if reception overshoots what was ordered).
     */
    public function quantiteRestante(): string
    {
        $restante = bcsub((string) $this->quantite_commandee, (string) $this->quantite_recue, 3);

        return bccomp($restante, '0', 3) === -1 ? '0.000' : $restante;
    }

    /**
     * Business rule: whether this line has been fully received.
     */
    public function estEntierementRecue(): bool
    {
        return bccomp((string) $this->quantite_recue, (string) $this->quantite_commandee, 3) >= 0;
    }
}
