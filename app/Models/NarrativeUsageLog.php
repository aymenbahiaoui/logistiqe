<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One row per App\Services\Narrative\NarrativeService call attempt (success
 * or fallback) — the billing/audit trail required by Prompt 15's "coûts par
 * société" requirement. Written by App\Services\Narrative\NarrativeUsageLogger,
 * never updated afterwards.
 */
class NarrativeUsageLog extends Model
{
    use BelongsToCompany, HasFactory;

    protected $table = 'narrative_usage_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'agent',
        'modele',
        'tokens_entree',
        'tokens_sortie',
        'cout_estime_centimes',
        'succes',
    ];

    protected function casts(): array
    {
        return [
            'tokens_entree' => 'integer',
            'tokens_sortie' => 'integer',
            'cout_estime_centimes' => 'integer',
            'succes' => 'boolean',
        ];
    }
}
