<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) — a
 * per-company override of one plan-tier quota (see App\Services\Plans\Plan
 * for the three defaults this replaces: produits/imports_par_mois/
 * appels_ia_par_mois). `limite === null` on an EXISTING row means "illimité"
 * (an explicit override), which is different from no row at all (meaning
 * "no override — use the plan default") — see App\Services\Plans\QuotaTracker.
 */
class CompanyQuotaOverride extends Model
{
    public const TYPE_PRODUITS = 'produits';

    public const TYPE_IMPORTS_PAR_MOIS = 'imports_par_mois';

    public const TYPE_APPELS_IA_PAR_MOIS = 'appels_ia_par_mois';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'type',
        'limite',
        'defini_par_console_user_id',
    ];

    protected function casts(): array
    {
        return [
            'limite' => 'integer',
        ];
    }
}
