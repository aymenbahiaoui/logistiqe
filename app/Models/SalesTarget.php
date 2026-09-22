<?php

namespace App\Models;

use App\Enums\SalesTargetScope;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A company's sales objective for one calendar month and one scope —
 * upsert-latest per (company, période, portée), see the migration's
 * docblock for why this is not a history log.
 */
class SalesTarget extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'periode',
        'portee',
        'portee_reference',
        'product_id',
        'quantite_cible',
        'montant_cible_dh',
        'auteur_id',
    ];

    protected function casts(): array
    {
        return [
            'periode' => 'date',
            'portee' => SalesTargetScope::class,
            'quantite_cible' => 'decimal:3',
            'montant_cible_dh' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Product, SalesTarget>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, SalesTarget>
     */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    /**
     * Finds the existing target for this natural key, or a new, unsaved
     * instance pre-filled with the key. `whereDate()`, not a plain
     * `where()`/`updateOrCreate()`, on `periode`: see
     * App\Models\ForecastSnapshot::firstOrNewParCleNaturelle()'s docblock
     * for why a raw string never matches a `date`-cast column via
     * `updateOrCreate()`'s search array.
     */
    public static function firstOrNewParCleNaturelle(int $companyId, SalesTargetScope $portee, string $porteeReference, string $periode): self
    {
        return static::where('company_id', $companyId)
            ->where('portee', $portee->value)
            ->where('portee_reference', $porteeReference)
            ->whereDate('periode', $periode)
            ->first() ?? new self([
                'company_id' => $companyId,
                'portee' => $portee->value,
                'portee_reference' => $porteeReference,
                'periode' => $periode,
            ]);
    }
}
