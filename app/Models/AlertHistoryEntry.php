<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per state transition an Alert went through — automatic
 * (App\Services\Alerts\AlertEngine: creee, mise_a_jour,
 * resolue_automatiquement, reouverte) or user-triggered
 * (App\Http\Controllers\AlertController: marquee_traitee, ignoree,
 * reportee). `donnees` carries the AlertCandidate snapshot (automatic
 * events) or the action's own payload (e.g. the ignore motif), never just a
 * bare timestamp — see App\Services\Alerts\AlertCandidate::$donnees.
 */
class AlertHistoryEntry extends Model
{
    protected $table = 'alert_history';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alert_id',
        'evenement',
        'donnees',
        'survenu_le',
        'auteur_id',
    ];

    protected function casts(): array
    {
        return [
            'donnees' => 'array',
            'survenu_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Alert, AlertHistoryEntry>
     */
    public function alert(): BelongsTo
    {
        return $this->belongsTo(Alert::class);
    }

    /**
     * The user who triggered this event — null for an automatic AlertEngine
     * transition.
     *
     * @return BelongsTo<User, AlertHistoryEntry>
     */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
