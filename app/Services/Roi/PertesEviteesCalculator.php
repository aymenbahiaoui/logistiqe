<?php

namespace App\Services\Roi;

use App\Enums\TypeGainRoi;
use App\Models\Company;
use App\Models\DlcLossHistoryEntry;
use App\Services\Logistics\Confidence;
use App\Services\Roi\Contracts\GainCalculator;
use App\Services\Roi\Results\GainCalcule;
use Carbon\CarbonImmutable;

/**
 * §2b — généralise dlc_loss_history : ne recalcule rien, se contente de lire
 * la table déjà tenue à jour par App\Jobs\DetectDlcLosses (valeur réellement
 * perdue) et App\Console\Commands\RecalculateDlcCommand (valeur à risque
 * détectée), pour chaque mois clos depuis l'activation de la société.
 */
final class PertesEviteesCalculator implements GainCalculator
{
    public function calculer(int $companyId, CarbonImmutable $dateReference): array
    {
        $company = Company::find($companyId);
        if ($company === null || $company->activated_at === null) {
            return [];
        }

        $activation = CarbonImmutable::parse($company->activated_at);

        $entries = DlcLossHistoryEntry::where('company_id', $companyId)
            ->whereDate('mois', '>=', $activation->startOfMonth()->toDateString())
            ->whereDate('mois', '<=', $dateReference->toDateString())
            ->get();

        $gains = [];

        foreach ($entries as $entry) {
            // PRUDENCE : jamais négatif — une valeur réellement perdue plus
            // élevée que la valeur détectée (arrivées tardives dans le mois)
            // ne doit jamais se traduire par un gain négatif.
            $montant = max(0.0, (float) $entry->valeur_a_risque_detectee - (float) $entry->valeur_reellement_perdue);

            if ($montant <= 0.0) {
                continue;
            }

            $gains[] = new GainCalcule(
                type: TypeGainRoi::PerteEvitee,
                sourceType: DlcLossHistoryEntry::class,
                sourceId: $entry->id,
                montantDh: $montant,
                methode: 'Valeur des lots détectés à risque de péremption ce mois-ci, moins la valeur '
                    .'réellement perdue (dlc_loss_history) — valorisé au coût d\'achat.',
                donneesCalcul: [
                    'valeur_a_risque_detectee_dh' => (float) $entry->valeur_a_risque_detectee,
                    'valeur_reellement_perdue_dh' => (float) $entry->valeur_reellement_perdue,
                ],
                confiance: Confidence::Elevee,
                periode: CarbonImmutable::parse($entry->mois)->startOfMonth(),
            );
        }

        return $gains;
    }
}
