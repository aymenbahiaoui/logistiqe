<?php

namespace App\Models;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Alert extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'type',
        'agent_emetteur',
        'niveau',
        'alertable_type',
        'alertable_id',
        'titre',
        'explication',
        'action_recommandee',
        'echeance',
        'statut',
        'premiere_detection_le',
        'derniere_detection_le',
        'motif_ignoree',
        'reportee_jusqu_au',
        'derniere_donnees',
        'montant_en_jeu_dh',
        'nombre_clients_concernes',
        'valide_par_user_id',
        'valide_le',
    ];

    protected function casts(): array
    {
        return [
            'niveau' => AlertLevel::class,
            'statut' => AlertStatus::class,
            'echeance' => 'date',
            'premiere_detection_le' => 'datetime',
            'derniere_detection_le' => 'datetime',
            'reportee_jusqu_au' => 'date',
            'derniere_donnees' => 'array',
            'montant_en_jeu_dh' => 'decimal:2',
            'nombre_clients_concernes' => 'integer',
            'valide_le' => 'datetime',
        ];
    }

    /**
     * Full audit trail of every automatic and user-triggered transition this
     * alert went through (see App\Services\Alerts\AlertEngine).
     *
     * @return HasMany<AlertHistoryEntry, Alert>
     */
    public function historique(): HasMany
    {
        return $this->hasMany(AlertHistoryEntry::class);
    }

    /**
     * The entity this alert concerns (a StockItem, a Delivery, etc.).
     *
     * @return MorphTo<Model, Alert>
     */
    public function alertable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The user who validated a remise recommendation requiring authorization
     * (Phase 2 §5) — see App\Http\Controllers\AlertController::valider().
     *
     * @return BelongsTo<User, Alert>
     */
    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par_user_id');
    }
}
