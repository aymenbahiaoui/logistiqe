<?php

namespace App\Services\Roi;

use App\Enums\TypeGainRoi;
use App\Models\CompanySettings;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\Commercial\CustomerChurnDetector;
use App\Services\Logistics\Confidence;
use App\Services\Roi\Contracts\GainCalculator;
use App\Services\Roi\Results\GainCalcule;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Collection;

/**
 * §2c — relances réussies. Réutilise App\Services\Commercial\
 * CustomerChurnDetector tel quel pour identifier les clients en rupture,
 * sans réimplémenter sa logique de détection.
 *
 * ## Pourquoi la vérification se fait AVANT chaque achat candidat, pas "à
 * aujourd'hui"
 *
 * CustomerChurnDetector classe un client par rapport à SON achat le plus
 * récent connu à la date de référence donnée. Si on lui passait tout
 * l'historique (y compris un achat de retour déjà survenu) avec pour
 * référence "maintenant", cet achat de retour deviendrait lui-même le
 * "dernier achat" et le client ne serait plus jamais détecté comme en
 * rupture — le retour serait donc structurellement invisible. Ce
 * calculateur rejoue donc, pour chaque achat candidat d'un client, l'état
 * de CustomerChurnDetector juste AVANT cet achat (avec seulement les achats
 * antérieurs) : si le client y était en rupture, cet achat est un retour
 * réel.
 *
 * Le "volume habituel d'avant l'arrêt" n'est pas exposé par
 * CustomerChurnDetector (ClientEnRupture ne porte que le manque à gagner
 * estimé, pas le volume brut) : recalculé ici directement depuis le même
 * historique de ventes brut déjà en main, sans toucher au calculateur.
 */
final class ClientsRecuperesCalculator implements GainCalculator
{
    private const HISTORIQUE_JOURS = 400;

    private const FENETRE_VOLUME_JOURS = 90;

    public function __construct(
        private readonly CustomerChurnDetector $churnDetector,
    ) {}

    public function calculer(int $companyId, CarbonImmutable $dateReference): array
    {
        $settings = CompanySettings::forCompany($companyId);
        $seuilJoursRetour = (int) $settings->seuil_jours_retour_client_recupere;

        $depuis = $dateReference->copy()->subDays(self::HISTORIQUE_JOURS);
        $ventes = Sale::where('company_id', $companyId)
            ->whereNotNull('customer_id')
            ->where('date_vente', '>=', $depuis->toDateString())
            ->where('date_vente', '<=', $dateReference->toDateString())
            ->with('product:id,prix_achat')
            ->select('id', 'company_id', 'customer_id', 'date_vente', 'montant', 'quantite', 'product_id')
            ->get();

        if ($ventes->isEmpty()) {
            return [];
        }

        $noms = Customer::whereIn('id', $ventes->pluck('customer_id')->unique())->pluck('nom', 'id');

        $gains = [];

        foreach ($ventes->groupBy('customer_id') as $customerId => $ventesClient) {
            $ventesClient = $ventesClient->sortBy('date_vente')->values();
            $nom = $noms[$customerId] ?? "Client #{$customerId}";

            $gain = $this->chercherRetour($customerId, $nom, $ventesClient, $seuilJoursRetour);

            if ($gain !== null) {
                $gains[] = $gain;
            }
        }

        return $gains;
    }

    /**
     * @param  Collection<int, Sale>  $ventesClient  triées par date croissante
     */
    private function chercherRetour(int $customerId, string $nom, Collection $ventesClient, int $seuilJoursRetour): ?GainCalcule
    {
        // Un seul gain "client récupéré" par client sur toute la durée de
        // vie de la société (contrainte d'unicité du registre sur
        // company_id/type/source_type/source_id) : on s'arrête au premier
        // retour trouvé.
        for ($i = 1; $i < $ventesClient->count(); $i++) {
            $achatsAnterieurs = $ventesClient->slice(0, $i);
            $achatCandidat = $ventesClient[$i];
            $dateAchatCandidat = CarbonImmutable::parse($achatCandidat->date_vente);

            $historique = [[
                'customerId' => $customerId,
                'customerNom' => $nom,
                'achats' => $achatsAnterieurs->map(fn (Sale $v) => [
                    'date' => new DateTimeImmutable($v->date_vente->toDateString()),
                    'montant' => (float) $v->montant,
                ])->all(),
            ]];

            $resultat = $this->churnDetector->detecter($historique, $dateAchatCandidat->subDay()->toDateTimeImmutable());

            if ($resultat->estVide()) {
                continue;
            }

            $clientEnRupture = $resultat->clients[0];
            $dateDernierAchat = CarbonImmutable::parse($clientEnRupture->dateDernierAchat);

            if ($dateAchatCandidat->gt($dateDernierAchat->addDays($seuilJoursRetour))) {
                continue;
            }

            $gain = $this->calculerGain($customerId, $ventesClient, $dateDernierAchat, $dateAchatCandidat);

            if ($gain !== null) {
                return $gain;
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, Sale>  $ventesClient
     */
    private function calculerGain(
        int $customerId,
        Collection $ventesClient,
        CarbonImmutable $dateDernierAchat,
        CarbonImmutable $dateRetour,
    ): ?GainCalcule {
        $finFenetreRetour = $dateRetour->addDays(self::FENETRE_VOLUME_JOURS);

        $ventesPeriodeRetour = $ventesClient->filter(
            fn (Sale $v) => CarbonImmutable::parse($v->date_vente)->gte($dateRetour)
                && CarbonImmutable::parse($v->date_vente)->lte($finFenetreRetour)
        );

        $volumeRetourDh = (float) $ventesPeriodeRetour->sum('montant');
        $margeRetourDh = (float) $ventesPeriodeRetour->sum(
            fn (Sale $v) => (float) $v->montant - ((float) $v->quantite * (float) ($v->product?->prix_achat ?? 0.0))
        );

        $debutFenetreHabituelle = $dateDernierAchat->subDays(self::FENETRE_VOLUME_JOURS);
        $volumeHabituelDh = (float) $ventesClient->filter(
            fn (Sale $v) => CarbonImmutable::parse($v->date_vente)->gte($debutFenetreHabituelle)
                && CarbonImmutable::parse($v->date_vente)->lte($dateDernierAchat)
        )->sum('montant');

        if ($volumeHabituelDh <= 0.0 || $volumeRetourDh <= 0.0) {
            return null;
        }

        // PRUDENCE : le retour n'est jamais valorisé au-delà du volume
        // habituel d'avant l'arrêt — un client qui revient en achetant
        // BEAUCOUP plus que d'habitude ne doit pas gonfler artificiellement
        // le gain attribué à la plateforme.
        $ratioPlafond = min(1.0, $volumeHabituelDh / $volumeRetourDh);
        $montant = max(0.0, $margeRetourDh * $ratioPlafond);

        if ($montant <= 0.0) {
            return null;
        }

        return new GainCalcule(
            type: TypeGainRoi::ClientRecupere,
            sourceType: Customer::class,
            sourceId: $customerId,
            montantDh: $montant,
            methode: 'Marge des commandes des 90 jours suivant le retour d\'un client signalé en rupture par '
                .'CustomerChurnDetector (vérifié juste avant l\'achat de retour), plafonnée à son volume '
                .'habituel des 90 jours précédant l\'arrêt.',
            donneesCalcul: [
                'date_dernier_achat' => $dateDernierAchat->toDateString(),
                'date_retour' => $dateRetour->toDateString(),
                'volume_retour_dh' => $volumeRetourDh,
                'volume_habituel_dh' => $volumeHabituelDh,
                'marge_retour_dh' => $margeRetourDh,
            ],
            confiance: Confidence::Moyenne,
            periode: $dateRetour->startOfMonth(),
        );
    }
}
