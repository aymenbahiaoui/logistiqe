<?php

namespace App\Services\Commercial;

use App\Enums\ActionCommerciale;
use App\Enums\DlcEscalationLevel;
use App\Services\Commercial\Results\RecommandationCommercialeResult;
use App\Support\Money;
use DateTimeImmutable;

/**
 * Business plan §5: chooses one of the five commercial actions for a scope
 * already flagged as sous-performante, via an ORDERED, documented rule
 * chain — the first rule whose condition holds wins. Pure PHP: every signal
 * arrives pre-resolved on CommercialContextInput, no Eloquent here.
 *
 * ## Precedence, in order, and why
 *
 * 1. DLC risk (Destockage/Liquidation) -> Liquidation. NEVER contradicts a
 *    recommendation App\Services\Dlc\DlcRiskAnalyzer already emitted (the
 *    spec's explicit constraint) — checked first so nothing below can
 *    override it. DLC at Promotion level maps onto ReductionTarifaire (DLC's
 *    own suggested treatment at that stage), also before any other rule.
 * 2. Rotation quasi nulle (Agent Stock's own RotationFaible classification,
 *    with no DLC signal in play) -> Liquidation: a non-perishable product
 *    that essentially never sells has the same "stop carrying it" logic as
 *    an expiring lot.
 * 3. Plusieurs références de la même gamme en baisse (>= 2 sibling
 *    products) -> LotPromotionnel: a gamme-wide softness is better cleared
 *    as a bundle than product-by-product.
 * 4. Baisse concentrée sur une zone/un canal -> AnimationCommerciale
 *    (ciblée): the product itself sells fine elsewhere, so the fix is
 *    local, not a blanket discount.
 * 5. Clients réguliers qui ont cessé d'acheter -> RelanceClients, with the
 *    nominative list from CustomerChurnDetector.
 * 6. Stock élevé + couverture longue + marge confortable -> ReductionTarifaire.
 * 7. Fallback: AnimationCommerciale — always available, never costs
 *    marge/budget, so it's the safe default when nothing more specific
 *    applies but the scope is still flagged sous-performante.
 *
 * ## Commercial constraints (Prompt 20 §4)
 *
 * A discount-based action (ReductionTarifaire/LotPromotionnel) is:
 *  - clamped so the resulting margin never drops below `margeMinimalePourcentage`;
 *  - clamped to `remiseMaximalePourcentage`;
 *  - if the useful discount would need to exceed either clamp, the
 *    recommender switches to a non-discount action instead of ever
 *    proposing a forbidden one, and says so explicitly
 *    (`contrainteAppliquee`);
 *  - if `budgetPromotionnelRestantDh` is already exhausted (<= 0), every
 *    PAYING action (ActionCommerciale::estPayante()) is likewise replaced
 *    by a free one, with the same explicit note.
 */
final class CommercialActionRecommender
{
    private const JOURS_ECHEANCE_LIQUIDATION = 7;

    private const JOURS_ECHEANCE_PROMOTION = 14;

    private const JOURS_ECHEANCE_ANIMATION = 14;

    private const JOURS_ECHEANCE_RELANCE = 10;

    /** Minimum margin headroom (points above marge minimale) worth proposing as a discount at all. */
    private const REMISE_SOUHAITEE_POURCENTAGE = 10.0;

    public function recommander(
        CommercialContextInput $contexte,
        float $margeMinimalePourcentage,
        float $remiseMaximalePourcentage,
        float $budgetPromotionnelRestantDh,
        DateTimeImmutable $dateReference,
    ): RecommandationCommercialeResult {
        if ($contexte->niveauDlcLePlusUrgent === DlcEscalationLevel::Liquidation
            || $contexte->niveauDlcLePlusUrgent === DlcEscalationLevel::Destockage) {
            return $this->liquidation($contexte, $dateReference, 'Un lot de ce produit est déjà en alerte DLC (déstockage/liquidation) — cette recommandation reprend le même niveau d\'urgence sans le contredire.');
        }

        if ($contexte->niveauDlcLePlusUrgent === DlcEscalationLevel::Promotion) {
            return $this->reductionTarifaire($contexte, $margeMinimalePourcentage, $remiseMaximalePourcentage, $budgetPromotionnelRestantDh, $dateReference, 'Un lot de ce produit est déjà en alerte DLC (promotion) — cette recommandation reprend la même orientation sans la contredire.');
        }

        if ($contexte->rotationQuasiNulle) {
            return $this->liquidation($contexte, $dateReference, 'La rotation de ce produit est quasi nulle : il immobilise du stock sans se vendre.');
        }

        if ($contexte->referencesGammeEnBaisseCount >= 2) {
            return $this->action(
                ActionCommerciale::LotPromotionnel,
                sprintf('%d autres références de la même gamme sont également en baisse.', $contexte->referencesGammeEnBaisseCount),
                $contexte,
                $dateReference->modify('+'.self::JOURS_ECHEANCE_PROMOTION.' days'),
            );
        }

        if ($contexte->zoneConcentreeEnBaisse !== null || $contexte->canalConcentreEnBaisse !== null) {
            $localisation = $contexte->zoneConcentreeEnBaisse ?? $contexte->canalConcentreEnBaisse;
            $type = $contexte->zoneConcentreeEnBaisse !== null ? 'la zone' : 'le canal';

            return $this->action(
                ActionCommerciale::AnimationCommerciale,
                sprintf('La baisse est concentrée sur %s "%s" — le produit se vend normalement ailleurs.', $type, $localisation),
                $contexte,
                $dateReference->modify('+'.self::JOURS_ECHEANCE_ANIMATION.' days'),
            );
        }

        if (! $contexte->churn->estVide()) {
            return $this->relanceClients($contexte, $dateReference);
        }

        if ($this->stockEleveEtMargeSuffisante($contexte, $margeMinimalePourcentage)) {
            return $this->reductionTarifaire($contexte, $margeMinimalePourcentage, $remiseMaximalePourcentage, $budgetPromotionnelRestantDh, $dateReference, sprintf(
                'Stock élevé (%s jours de couverture) et marge confortable (%.0f%%) : une baisse de prix ciblée peut accélérer l\'écoulement sans compromettre la rentabilité.',
                $contexte->couvertureJours !== null ? number_format($contexte->couvertureJours, 0) : '—',
                $contexte->margeActuellePourcentage ?? 0.0,
            ));
        }

        return $this->action(
            ActionCommerciale::AnimationCommerciale,
            'Sous-performance détectée sans signal plus spécifique (stock, gamme, zone/canal ou clients) : une animation commerciale générique est l\'action la plus sûre.',
            $contexte,
            $dateReference->modify('+'.self::JOURS_ECHEANCE_ANIMATION.' days'),
        );
    }

    private function stockEleveEtMargeSuffisante(CommercialContextInput $contexte, float $margeMinimalePourcentage): bool
    {
        // "Couverture longue" mirrors Agent Stock's own surstock framing
        // (company_settings.seuil_surstock_jours_couverture) loosely — this
        // recommender doesn't re-read that per-company threshold (it isn't
        // passed in), so it uses a fixed, documented floor consistent with
        // that feature's own TPE/PME default (120 jours).
        $couvertureLongue = $contexte->couvertureJours !== null && $contexte->couvertureJours >= 90.0;
        $margeConfortable = $contexte->margeActuellePourcentage !== null
            && $contexte->margeActuellePourcentage >= $margeMinimalePourcentage + self::REMISE_SOUHAITEE_POURCENTAGE;

        return $couvertureLongue && $margeConfortable;
    }

    private function liquidation(CommercialContextInput $contexte, DateTimeImmutable $dateReference, string $raison): RecommandationCommercialeResult
    {
        return new RecommandationCommercialeResult(
            action: ActionCommerciale::Liquidation,
            raison: $raison,
            impactEstimeDh: $contexte->valeurStockDisponibleDh,
            echeance: $dateReference->modify('+'.self::JOURS_ECHEANCE_LIQUIDATION.' days'),
            remiseProposeePourcentage: null,
            contrainteAppliquee: null,
        );
    }

    private function relanceClients(CommercialContextInput $contexte, DateTimeImmutable $dateReference): RecommandationCommercialeResult
    {
        $nombreClients = count($contexte->churn->clients);

        return new RecommandationCommercialeResult(
            action: ActionCommerciale::RelanceClients,
            raison: sprintf(
                '%d client(s) régulier(s) n\'ont pas commandé depuis plus longtemps que leur fréquence habituelle, pour un volume estimé de %s.',
                $nombreClients,
                Money::dh($contexte->churn->volumeTotalPerduEstimeDh),
            ),
            impactEstimeDh: $contexte->churn->volumeTotalPerduEstimeDh,
            echeance: $dateReference->modify('+'.self::JOURS_ECHEANCE_RELANCE.' days'),
            remiseProposeePourcentage: null,
            contrainteAppliquee: null,
            clientsARelancer: $contexte->churn->clients,
        );
    }

    /**
     * Builds a ReductionTarifaire recommendation, applying both commercial
     * constraints in order (marge minimale first, since it's the hard
     * business-survival floor; remise maximale second; budget last, since
     * it's a monthly ceiling on the number of paying actions, not on any
     * one discount's size) — switching to a free fallback action the moment
     * either constraint can't be satisfied, per the spec's explicit
     * instruction to never propose a forbidden discount.
     */
    private function reductionTarifaire(
        CommercialContextInput $contexte,
        float $margeMinimalePourcentage,
        float $remiseMaximalePourcentage,
        float $budgetPromotionnelRestantDh,
        DateTimeImmutable $dateReference,
        string $raison,
    ): RecommandationCommercialeResult {
        $margeActuelle = $contexte->margeActuellePourcentage;
        $margeDisponible = $margeActuelle !== null ? max(0.0, $margeActuelle - $margeMinimalePourcentage) : 0.0;

        $remisePlafonnee = min(self::REMISE_SOUHAITEE_POURCENTAGE, $margeDisponible, $remiseMaximalePourcentage);

        if ($remisePlafonnee <= 0.0) {
            return $this->action(
                ActionCommerciale::AnimationCommerciale,
                $raison,
                $contexte,
                $dateReference->modify('+'.self::JOURS_ECHEANCE_ANIMATION.' days'),
                contrainteAppliquee: sprintf(
                    'Remise utile plafonnée à 0%% par la marge minimale (%.0f%%) ou la remise maximale (%.0f%%) configurées : bascule vers une action sans remise.',
                    $margeMinimalePourcentage,
                    $remiseMaximalePourcentage,
                ),
            );
        }

        if ($budgetPromotionnelRestantDh <= 0.0) {
            return $this->action(
                ActionCommerciale::RelanceClients,
                $raison,
                $contexte,
                $dateReference->modify('+'.self::JOURS_ECHEANCE_RELANCE.' days'),
                contrainteAppliquee: 'Budget promotionnel du mois épuisé : bascule vers une action sans coût.',
            );
        }

        return new RecommandationCommercialeResult(
            action: ActionCommerciale::ReductionTarifaire,
            raison: $raison,
            impactEstimeDh: $contexte->montantRealiseePeriodeDh * ($remisePlafonnee / 100.0),
            echeance: $dateReference->modify('+'.self::JOURS_ECHEANCE_PROMOTION.' days'),
            remiseProposeePourcentage: $remisePlafonnee,
            contrainteAppliquee: $remisePlafonnee < self::REMISE_SOUHAITEE_POURCENTAGE
                ? sprintf('Remise plafonnée à %.1f%% (au lieu de %.1f%% souhaités) par la marge minimale ou la remise maximale.', $remisePlafonnee, self::REMISE_SOUHAITEE_POURCENTAGE)
                : null,
        );
    }

    private function action(
        ActionCommerciale $action,
        string $raison,
        CommercialContextInput $contexte,
        DateTimeImmutable $echeance,
        ?string $contrainteAppliquee = null,
    ): RecommandationCommercialeResult {
        return new RecommandationCommercialeResult(
            action: $action,
            raison: $raison,
            impactEstimeDh: $contexte->montantRealiseePeriodeDh,
            echeance: $echeance,
            remiseProposeePourcentage: null,
            contrainteAppliquee: $contrainteAppliquee,
        );
    }
}
