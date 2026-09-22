<?php

namespace App\Services\Roi;

use App\Enums\TypeGainRoi;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\PurchaseOrder;
use App\Services\Logistics\Confidence;
use App\Services\Roi\Contracts\GainCalculator;
use App\Services\Roi\Results\GainCalcule;
use App\Services\Roi\Support\CommandeUrgenteClassifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * §2e — commandes urgentes évitées. Référence = taux de commandes urgentes
 * (App\Services\Roi\Support\CommandeUrgenteClassifier) sur l'historique
 * importé antérieur à l'activation ; comparé au taux depuis l'activation.
 * Tant que `majoration_commande_urgente_dh` n'est pas configuré (aucune
 * valeur par défaut, voir CompanySettings), cet indicateur reste "non
 * disponible" — jamais estimé.
 */
final class EconomieAchatCalculator implements GainCalculator
{
    public function __construct(
        private readonly CommandeUrgenteClassifier $classifier,
    ) {}

    public function calculer(int $companyId, CarbonImmutable $dateReference): array
    {
        $company = Company::find($companyId);
        if ($company === null || $company->activated_at === null) {
            return [];
        }

        $settings = CompanySettings::forCompany($companyId);
        $majoration = $settings->majoration_commande_urgente_dh;
        if ($majoration === null) {
            return [];
        }

        $activation = CarbonImmutable::parse($company->activated_at);
        $seuilJours = (int) $settings->seuil_commande_urgente_jours;

        $commandesReference = PurchaseOrder::where('company_id', $companyId)
            ->whereDate('date_commande', '<', $activation->toDateString())
            ->get(['date_commande', 'date_promise']);

        $commandesActuelles = PurchaseOrder::where('company_id', $companyId)
            ->whereDate('date_commande', '>=', $activation->toDateString())
            ->whereDate('date_commande', '<=', $dateReference->toDateString())
            ->get(['date_commande', 'date_promise']);

        if ($commandesReference->isEmpty() || $commandesActuelles->isEmpty()) {
            return [];
        }

        $tauxReference = $this->tauxUrgence($commandesReference, $seuilJours);
        $tauxActuel = $this->tauxUrgence($commandesActuelles, $seuilJours);

        $reductionTaux = max(0.0, $tauxReference - $tauxActuel);
        if ($reductionTaux <= 0.0) {
            return [];
        }

        $commandesEvitees = $reductionTaux * $commandesActuelles->count();
        $montant = max(0.0, $commandesEvitees * (float) $majoration);

        if ($montant <= 0.0) {
            return [];
        }

        return [new GainCalcule(
            type: TypeGainRoi::EconomieAchat,
            sourceType: 'periode',
            sourceId: (int) $dateReference->format('Ym'),
            montantDh: $montant,
            methode: sprintf(
                'Taux de commandes urgentes avant activation (%.1f%%) moins le taux actuel (%.1f%%), '
                    .'× nombre de commandes actuelles × majoration moyenne d\'une commande urgente '
                    .'(%s DH, paramètre renseigné).',
                $tauxReference * 100,
                $tauxActuel * 100,
                number_format((float) $majoration, 2, ',', ' '),
            ),
            donneesCalcul: [
                'taux_urgence_reference' => $tauxReference,
                'taux_urgence_actuel' => $tauxActuel,
                'nombre_commandes_actuelles' => $commandesActuelles->count(),
                'commandes_evitees_estimees' => $commandesEvitees,
                'majoration_dh' => (float) $majoration,
            ],
            confiance: Confidence::Moyenne,
            periode: $dateReference->startOfMonth(),
        )];
    }

    private function tauxUrgence(Collection $commandes, int $seuilJours): float
    {
        $total = $commandes->count();
        if ($total === 0) {
            return 0.0;
        }

        $urgentes = $commandes->filter(fn (PurchaseOrder $c) => $this->classifier->estUrgente($c, $seuilJours))->count();

        return $urgentes / $total;
    }
}
