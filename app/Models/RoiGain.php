<?php

namespace App\Models;

use App\Enums\TypeGainRoi;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * The single source of truth for every ROI figure the product shows
 * (business plan §15). See docs/methodologie-roi.md for the full
 * methodology and App\Services\Roi for the calculators that populate this
 * table via App\Console\Commands\CalculateRoiCommand.
 *
 * `source_type`/`source_id` do not always point at a real Eloquent model:
 * for the two company-wide monthly aggregate types (economie_stock,
 * economie_achat), source_type is the literal string 'periode' and
 * source_id is the month encoded as YYYYMM — `source()` only resolves to a
 * real model for the other three types.
 */
class RoiGain extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'type',
        'source_type',
        'source_id',
        'montant_dh',
        'methode',
        'donnees_calcul',
        'confiance',
        'periode',
        'calcule_le',
    ];

    protected function casts(): array
    {
        return [
            'type' => TypeGainRoi::class,
            'montant_dh' => 'decimal:2',
            'donnees_calcul' => 'array',
            'periode' => 'date',
            'calcule_le' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, RoiGain>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
