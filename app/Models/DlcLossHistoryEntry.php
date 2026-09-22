<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * One (company, calendar month) row of the DLC loss-prevention ledger — see
 * the `dlc_loss_history` migration's docblock for the exact semantics of
 * `valeur_a_risque_detectee` (a monthly snapshot) vs.
 * `valeur_reellement_perdue` (a running accumulator), and
 * App\Services\Executive\ExecutiveSummaryService::pertesDlcEvitees() for how
 * this feeds the "pertes DLC évitées" KPI.
 */
class DlcLossHistoryEntry extends Model
{
    use BelongsToCompany;

    protected $table = 'dlc_loss_history';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'mois',
        'valeur_a_risque_detectee',
        'valeur_reellement_perdue',
    ];

    protected function casts(): array
    {
        return [
            'mois' => 'date',
            'valeur_a_risque_detectee' => 'decimal:2',
            'valeur_reellement_perdue' => 'decimal:2',
        ];
    }
}
