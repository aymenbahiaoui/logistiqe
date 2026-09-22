<?php

namespace App\Models;

use App\Enums\DlcEscalationLevel;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The CURRENT DLC-risk assessment for one lot (StockItem) — upsert-latest,
 * see the migration's docblock for why the grain is the lot, not the
 * product. Computed by App\Services\Dlc\DlcRiskAnalyzer, persisted by
 * App\Jobs\RecalculateDlcRisk.
 */
class DlcRiskAssessment extends Model
{
    use BelongsToCompany;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'stock_item_id',
        'product_id',
        'jours_restants',
        'jours_necessaires',
        'ratio',
        'niveau_escalade',
        'quantite_non_ecoulee',
        'valeur_a_risque',
        'confiance',
        'explication',
        'action_recommandee',
        'calcule_le',
    ];

    protected function casts(): array
    {
        return [
            'jours_restants' => 'integer',
            'jours_necessaires' => 'decimal:3',
            'ratio' => 'decimal:4',
            'niveau_escalade' => DlcEscalationLevel::class,
            'quantite_non_ecoulee' => 'decimal:3',
            'valeur_a_risque' => 'decimal:2',
            'calcule_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<StockItem, DlcRiskAssessment>
     */
    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }

    /**
     * @return BelongsTo<Product, DlcRiskAssessment>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
