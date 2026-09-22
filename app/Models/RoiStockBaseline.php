<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One reference row per company: the surstock value App\Services\Roi\
 * EconomieStockCalculator measures every subsequent reduction against. See
 * that class and docs/methodologie-roi.md for how/when this is captured.
 */
class RoiStockBaseline extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'valeur_surstock_reference_dh',
        'detail_produits',
        'mesuree_le',
        'methode',
        'confiance',
    ];

    protected function casts(): array
    {
        return [
            'valeur_surstock_reference_dh' => 'decimal:2',
            'detail_produits' => 'array',
            'mesuree_le' => 'datetime',
        ];
    }
}
