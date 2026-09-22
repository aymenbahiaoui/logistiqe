<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single "latest calculation" for one forecast target (a product, a gamme,
 * or a marque) and one horizon (30/60/90 days). Re-running forecast:run
 * upserts this row (see the unique index in its migration) rather than
 * keeping a history of past runs — this table always reflects "what we
 * currently believe demand will be over the next N days", not a log.
 */
class Forecast extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'cible_type',
        'cible_code',
        'product_id',
        'horizon_jours',
        'valeur',
        'methode',
        'confiance',
        'calcule_le',
    ];

    protected function casts(): array
    {
        return [
            'horizon_jours' => 'integer',
            'valeur' => 'decimal:3',
            'calcule_le' => 'datetime',
        ];
    }

    /**
     * Only meaningful when cible_type = 'produit'; null for gamme/marque
     * rows, which have no single product to point at.
     *
     * @return BelongsTo<Product, Forecast>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
