<?php

namespace App\Models;

use App\Enums\StockClassificationStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The CURRENT stock classification for one (company, product) pair —
 * upsert-latest, same idea as the `forecasts` table: this always reflects
 * what Agent Stock currently believes about a product, not a history log.
 * See App\Services\Inventory\StockClassifier for how the fields are decided
 * and App\Jobs\RecalculateStockClassification for how rows are (re)computed.
 */
class StockClassification extends Model
{
    use BelongsToCompany;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'product_id',
        'statut',
        'raison',
        'action_recommandee',
        'echeance',
        'quantite_suggeree',
        'fournisseur_suggere_id',
        'cout_estime',
        'confiance',
        'calcule_le',
    ];

    protected function casts(): array
    {
        return [
            'statut' => StockClassificationStatus::class,
            'echeance' => 'date',
            'quantite_suggeree' => 'decimal:3',
            'cout_estime' => 'decimal:2',
            'calcule_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, StockClassification>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Supplier, StockClassification>
     */
    public function fournisseurSuggere(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'fournisseur_suggere_id');
    }
}
