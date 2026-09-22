<?php

namespace App\Models;

use App\Enums\ForecastSnapshotOrigin;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An IMMUTABLE record of one prevision as it was actually emitted —
 * unlike App\Models\Forecast (upsert-latest, only ever holds the current
 * belief), a row here is written once by RunForecastCommand or
 * BacktestForecastCommand and never rewritten. `quantite_reelle` /
 * `ecart_pourcentage` / `evalue_le` start null and are filled in exactly
 * once, later, by App\Console\Commands\EvaluateForecastGapsCommand once
 * `periode_fin` has passed. See the `forecast_snapshots` migration's
 * docblock for the full rationale.
 */
class ForecastSnapshot extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'product_id',
        'genere_le',
        'horizon_jours',
        'periode_debut',
        'periode_fin',
        'quantite_prevue',
        'methode',
        'confiance',
        'origine',
        'quantite_reelle',
        'ecart_pourcentage',
        'evalue_le',
    ];

    protected function casts(): array
    {
        return [
            'genere_le' => 'datetime',
            'horizon_jours' => 'integer',
            'periode_debut' => 'date',
            'periode_fin' => 'date',
            'quantite_prevue' => 'decimal:3',
            'origine' => ForecastSnapshotOrigin::class,
            'quantite_reelle' => 'decimal:3',
            'ecart_pourcentage' => 'decimal:2',
            'evalue_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, ForecastSnapshot>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Finds the existing snapshot for this natural key (company, product,
     * periode_debut, horizon), or returns a new, unsaved instance pre-filled
     * with the key — the caller fills the remaining attributes and saves.
     *
     * `whereDate()`, not a plain `where()` / `updateOrCreate()`, on
     * `periode_debut`: `updateOrCreate`'s search array does a raw
     * `where($column, $value)` against the string it's given, but Eloquent's
     * `date` cast persists a full "Y-m-d H:i:s" value, so a plain string
     * never matches an existing row — see
     * App\Services\Import\ImportWriter::firstOrNewByDate()'s docblock for
     * the original precedent of this exact pitfall in this codebase.
     */
    public static function firstOrNewParCleNaturelle(int $companyId, int $productId, string $periodeDebut, int $horizonJours): self
    {
        return static::where('company_id', $companyId)
            ->where('product_id', $productId)
            ->whereDate('periode_debut', $periodeDebut)
            ->where('horizon_jours', $horizonJours)
            ->first() ?? new self([
                'company_id' => $companyId,
                'product_id' => $productId,
                'periode_debut' => $periodeDebut,
                'horizon_jours' => $horizonJours,
            ]);
    }
}
