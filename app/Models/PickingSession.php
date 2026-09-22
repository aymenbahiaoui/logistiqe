<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One picking run for a single `Delivery` — `debut` is set when a
 * preparateur starts preparing a delivery's lines from the warehouse,
 * `fin` when the preparation is done. `nombre_lignes`/`nombre_unites` are
 * snapshotted from the delivery at `terminer()` time (see
 * App\Http\Controllers\PickingSessionController) rather than recomputed
 * live later, since a delivery's lines can change after the fact (a line
 * marked non livrée, a manual reorder) and the KPI must reflect what was
 * actually picked at that moment, not the delivery's current state.
 */
class PickingSession extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'delivery_id',
        'preparateur_id',
        'zone_principale_id',
        'debut',
        'fin',
        'nombre_lignes',
        'nombre_unites',
    ];

    protected function casts(): array
    {
        return [
            'debut' => 'datetime',
            'fin' => 'datetime',
            'nombre_lignes' => 'integer',
            'nombre_unites' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Delivery, PickingSession>
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    /**
     * @return BelongsTo<User, PickingSession>
     */
    public function preparateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preparateur_id');
    }

    /**
     * @return BelongsTo<StorageZone, PickingSession>
     */
    public function zonePrincipale(): BelongsTo
    {
        return $this->belongsTo(StorageZone::class, 'zone_principale_id');
    }

    public function dureeSecondes(): ?int
    {
        if ($this->fin === null) {
            return null;
        }

        return $this->debut->diffInSeconds($this->fin);
    }
}
