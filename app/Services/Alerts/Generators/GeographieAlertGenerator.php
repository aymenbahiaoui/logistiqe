<?php

namespace App\Services\Alerts\Generators;

use App\Enums\AlertLevel;
use App\Enums\DynamiqueZone;
use App\Models\Company;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertGenerator;
use App\Services\Geographie\Results\ZoneAnalysisResult;
use App\Services\Geographie\Results\ZoneResult;
use App\Support\Money;
use DateTimeImmutable;

/**
 * `geographie_zone` — business plan §11's geographic risk/opportunity
 * signals, as alerts. Like StockAlertGenerator/ForecastAlertGenerator (and
 * unlike ForecastGapAlertGenerator/EntrepotAlertGenerator's append-only
 * facts), a zone's situation is a recomputable CURRENT state, so this is
 * always run as a full company sweep ($perimetre = null) and auto-resolves
 * when a zone's situation improves.
 *
 * No `alertable` model exists for a "zone" (it's a normalized string, not
 * an Eloquent row) — mirrors ForecastAlertGenerator's gamme/marque
 * handling: `alertable_type`/`alertable_id` stay null, and the STABLE zone
 * name (never the variable percentages) is folded into `titre` for
 * AlertEngine's dedup key, exactly like that generator's own precedent.
 *
 * ## Levels
 *
 * - **Vigilance** : dépendance à une zone au-delà du seuil configuré, OU
 *   recul "durable" (voir `estReculDurable()`).
 * - **Action requise** : la zone PRINCIPALE (la plus grosse par CA) est
 *   elle-même en recul, OU une attrition de clients réguliers touche une
 *   zone déjà identifiée comme principale ou en dépendance (pas n'importe
 *   quelle petite zone — la gravité vient de la combinaison taille + attrition,
 *   pas de l'attrition seule).
 */
final class GeographieAlertGenerator implements AlertGenerator
{
    private const JOURS_ECHEANCE_VIGILANCE = 14;

    private const JOURS_ECHEANCE_ACTION_REQUISE = 7;

    public function __construct(
        private readonly ZoneAnalysisResult $analyse,
        private readonly DateTimeImmutable $dateReference,
    ) {}

    public function nomAgent(): string
    {
        return 'agent_geographie';
    }

    public function genererAlertes(Company $company, ?array $perimetre = null): array
    {
        $candidats = [];

        foreach ($this->analyse->zones as $zone) {
            $candidat = $this->evaluerZone($zone);

            if ($candidat !== null) {
                $candidats[] = $candidat;
            }
        }

        return $candidats;
    }

    private function evaluerZone(ZoneResult $zone): ?AlertCandidate
    {
        $estZonePrincipale = $this->analyse->zonePrincipale?->zone === $zone->zone;
        $estEnDependance = $this->analyse->zoneEnDependance?->zone === $zone->zone;
        $reculDurable = $this->estReculDurable($zone);
        $attritionConcentree = ! $zone->attrition->estVide() && ($estZonePrincipale || $estEnDependance);
        $zonePrincipaleEnRecul = $estZonePrincipale && $zone->dynamique === DynamiqueZone::Recul;

        $actionRequise = $zonePrincipaleEnRecul || $attritionConcentree;
        $vigilance = $estEnDependance || $reculDurable;

        if (! $actionRequise && ! $vigilance) {
            return null;
        }

        $niveau = $actionRequise ? AlertLevel::ActionRequise : AlertLevel::Vigilance;
        $echeanceJours = $actionRequise ? self::JOURS_ECHEANCE_ACTION_REQUISE : self::JOURS_ECHEANCE_VIGILANCE;

        return new AlertCandidate(
            type: 'geographie_zone',
            niveau: $niveau,
            alertableType: null,
            alertableId: null,
            titre: sprintf('Zone %s', $zone->zone),
            explication: $this->explication($zone, $estEnDependance),
            actionRecommandee: $this->actionRecommandee($zone, $attritionConcentree, $reculDurable || $zonePrincipaleEnRecul),
            echeance: $this->dateReference->modify("+{$echeanceJours} days"),
            donnees: [
                'partDuCaPourcentage' => round($zone->partDuCaPourcentage, 1),
                'dynamique' => $zone->dynamique->value,
                'variationVsPeriodePrecedentePourcentage' => $zone->variationVsPeriodePrecedentePourcentage !== null
                    ? round($zone->variationVsPeriodePrecedentePourcentage, 1) : null,
                'estZonePrincipale' => $estZonePrincipale,
                'estEnDependance' => $estEnDependance,
                'nombreClientsARelancer' => count($zone->attrition->clients),
            ],
            montantEnJeuDh: $zone->caActuel,
            nombreClientsConcernes: $zone->clientsActifs,
            confiance: $zone->confiance,
        );
    }

    /**
     * "Durable" : le recul apparaît sur les deux points de comparaison
     * disponibles (période précédente ET année précédente) quand l'historique
     * le permet — un recul non corroboré par le N-1 reste un signal simple,
     * pas encore "durable". Sans historique N-1, la période précédente seule
     * suffit (comme UnderperformanceDetector, qui ne peut pas non plus exiger
     * plus d'historique qu'il n'en existe).
     */
    private function estReculDurable(ZoneResult $zone): bool
    {
        if ($zone->dynamique !== DynamiqueZone::Recul) {
            return false;
        }

        if ($zone->variationVsAnneePrecedentePourcentage === null) {
            return true;
        }

        return $zone->variationVsAnneePrecedentePourcentage < 0;
    }

    private function explication(ZoneResult $zone, bool $estEnDependance): string
    {
        $phrases = [sprintf(
            '%s représente %.0f%% du chiffre d\'affaires%s.',
            $zone->zone,
            $zone->partDuCaPourcentage,
            $zone->dynamique === DynamiqueZone::Recul
                ? sprintf(' et recule de %.0f%% par rapport à la période précédente', abs($zone->variationVsPeriodePrecedentePourcentage ?? 0.0))
                : '',
        )];

        if ($estEnDependance) {
            $phrases[] = 'Une baisse supplémentaire toucherait une part importante de l\'activité de la société.';
        }

        if (! $zone->attrition->estVide()) {
            $phrases[] = sprintf(
                '%d client(s) régulier(s) de cette zone n\'ont pas commandé depuis plus longtemps que leur fréquence habituelle, pour un volume estimé de %s.',
                count($zone->attrition->clients),
                Money::dh($zone->attrition->volumeTotalPerduEstimeDh),
            );
        }

        return implode(' ', $phrases);
    }

    private function actionRecommandee(ZoneResult $zone, bool $attritionConcentree, bool $renforcer): string
    {
        $action = $attritionConcentree
            ? sprintf('Relancer les %d client(s) inactif(s) de la zone', count($zone->attrition->clients))
            : ($renforcer ? sprintf('Renforcer les actions commerciales sur %s', $zone->zone) : sprintf('Surveiller l\'évolution de %s', $zone->zone));

        $zonesEnCroissance = array_values(array_filter(
            $this->analyse->zones,
            fn (ZoneResult $z): bool => $z->dynamique === DynamiqueZone::Croissance && $z->zone !== $zone->zone,
        ));

        if ($zonesEnCroissance !== []) {
            $noms = implode(' et ', array_map(fn (ZoneResult $z): string => $z->zone, array_slice($zonesEnCroissance, 0, 2)));
            $action .= sprintf(' et renforcer %s, en croissance', $noms);
        }

        return $action.'.';
    }
}
