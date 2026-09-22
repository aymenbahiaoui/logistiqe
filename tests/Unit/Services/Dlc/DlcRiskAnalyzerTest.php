<?php

namespace Tests\Unit\Services\Dlc;

use App\Enums\DlcEscalationLevel;
use App\Services\Dlc\DlcLotAnalysisInput;
use App\Services\Dlc\DlcRiskAnalyzer;
use App\Services\Logistics\Confidence;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Pure unit tests for App\Services\Dlc\DlcRiskAnalyzer — no Eloquent, no
 * database, mirroring the same architectural split already documented and
 * tested for App\Services\Inventory\StockClassifier
 * (tests/Unit/Services/Inventory/StockClassifierTest.php).
 */
class DlcRiskAnalyzerTest extends TestCase
{
    private const SEUIL_PROMOTION = 1.5;

    private const SEUIL_DESTOCKAGE = 1.0;

    private const SEUIL_LIQUIDATION = 0.5;

    private const REFERENCE = '2026-09-19';

    /**
     * Règle métier : au-dessus du seuil de promotion, le lot est classé
     * VenteNormaleRenforcee (le stade le moins urgent).
     */
    public function test_vente_normale_renforcee_when_ratio_above_promotion_threshold(): void
    {
        // 30 jours restants, vitesse 5/j, 100 unités -> joursNecessaires=20,
        // ratio = 30/20 = 1.5 -> pile au seuil de promotion (>= => normal).
        $resultat = $this->analyser(joursRestantsVoulu: 30, quantite: 100.0, vitesse: 5.0);

        $this->assertSame(DlcEscalationLevel::VenteNormaleRenforcee, $resultat->niveauEscalade);
        $this->assertEqualsWithDelta(1.5, $resultat->ratio, 0.001);
    }

    /**
     * Règle métier : un ratio entre les seuils déstockage et promotion
     * classe le lot Promotion.
     */
    public function test_promotion_when_ratio_between_destockage_and_promotion_thresholds(): void
    {
        // joursNecessaires = 100/5 = 20, joursRestants = 25 -> ratio = 1.25.
        $resultat = $this->analyser(joursRestantsVoulu: 25, quantite: 100.0, vitesse: 5.0);

        $this->assertSame(DlcEscalationLevel::Promotion, $resultat->niveauEscalade);
    }

    /**
     * Règle métier : un ratio entre les seuils liquidation et déstockage
     * classe le lot Destockage.
     */
    public function test_destockage_when_ratio_between_liquidation_and_destockage_thresholds(): void
    {
        // joursNecessaires = 100/5 = 20, joursRestants = 15 -> ratio = 0.75.
        $resultat = $this->analyser(joursRestantsVoulu: 15, quantite: 100.0, vitesse: 5.0);

        $this->assertSame(DlcEscalationLevel::Destockage, $resultat->niveauEscalade);
    }

    /**
     * Règle métier : un ratio sous le seuil de liquidation classe le lot
     * Liquidation (le stade le plus urgent).
     */
    public function test_liquidation_when_ratio_below_liquidation_threshold(): void
    {
        // joursNecessaires = 100/5 = 20, joursRestants = 5 -> ratio = 0.25.
        $resultat = $this->analyser(joursRestantsVoulu: 5, quantite: 100.0, vitesse: 5.0);

        $this->assertSame(DlcEscalationLevel::Liquidation, $resultat->niveauEscalade);
    }

    /**
     * Règle métier (limite exacte) : au seuil de déstockage pile, le lot
     * bascule côté Promotion (>= inclusif du côté le moins urgent).
     */
    public function test_boundary_exactly_at_destockage_threshold_is_promotion_not_destockage(): void
    {
        // joursNecessaires = 100/5 = 20, joursRestants = 20 -> ratio = 1.0.
        $resultat = $this->analyser(joursRestantsVoulu: 20, quantite: 100.0, vitesse: 5.0);

        $this->assertSame(DlcEscalationLevel::Promotion, $resultat->niveauEscalade);
    }

    /**
     * Règle métier (cas limite documenté) : une vitesse de vente nulle est
     * traitée comme "jamais" (joursNecessaires/ratio null), et pousse le lot
     * directement au niveau le plus sévère (Liquidation), jamais vers une
     * erreur — même avec beaucoup de jours restants avant la DLC.
     */
    public function test_zero_velocity_forces_liquidation_and_null_ratio_even_with_many_days_left(): void
    {
        $resultat = $this->analyser(joursRestantsVoulu: 90, quantite: 100.0, vitesse: 0.0);

        $this->assertSame(DlcEscalationLevel::Liquidation, $resultat->niveauEscalade);
        $this->assertNull($resultat->joursNecessaires);
        $this->assertNull($resultat->ratio);
    }

    /**
     * Règle métier (formule quantité/valeur à risque) : quantiteNonEcoulee =
     * max(0, quantiteDisponible - vitesse × joursRestants), valeurARisque =
     * quantiteNonEcoulee × prixAchat (valorisé au COÛT).
     */
    public function test_quantity_and_value_at_risk_formula(): void
    {
        // 100 unités, vitesse 5/j, 10 jours restants -> vendu = 50 ->
        // quantiteNonEcoulee = 50 ; prixAchat = 20 -> valeurARisque = 1000.
        $resultat = $this->analyser(joursRestantsVoulu: 10, quantite: 100.0, vitesse: 5.0, prixAchat: 20.0);

        $this->assertEqualsWithDelta(50.0, $resultat->quantiteNonEcoulee, 0.001);
        $this->assertEqualsWithDelta(1000.0, $resultat->valeurARisque, 0.001);
    }

    /**
     * Règle métier : quand la vitesse suffit à tout écouler avant la DLC,
     * la quantité non écoulée est plafonnée à 0 (jamais négative).
     */
    public function test_quantity_at_risk_is_floored_at_zero_when_velocity_would_clear_the_lot(): void
    {
        // 100 unités, vitesse 50/j, 10 jours restants -> vendu = 500 > 100.
        $resultat = $this->analyser(joursRestantsVoulu: 10, quantite: 100.0, vitesse: 50.0, prixAchat: 20.0);

        $this->assertSame(0.0, $resultat->quantiteNonEcoulee);
        $this->assertSame(0.0, $resultat->valeurARisque);
    }

    /**
     * Règle métier (collision réelle) : une DLC déjà dépassée (joursRestants
     * négatif) avec une vitesse non nulle produit un ratio négatif, qui
     * retombe naturellement sous le seuil de liquidation -> Liquidation,
     * sans branche spéciale nécessaire dans l'implémentation.
     */
    public function test_already_past_dlc_with_nonzero_velocity_collides_into_liquidation(): void
    {
        $resultat = $this->analyser(joursRestantsVoulu: -3, quantite: 100.0, vitesse: 5.0);

        $this->assertSame(DlcEscalationLevel::Liquidation, $resultat->niveauEscalade);
        $this->assertLessThan(0, $resultat->ratio);
        // Sellable window is over: the full remaining quantity is at risk.
        $this->assertEqualsWithDelta(100.0, $resultat->quantiteNonEcoulee, 0.001);
    }

    private function analyser(int $joursRestantsVoulu, float $quantite, float $vitesse, float $prixAchat = 20.0): \App\Services\Dlc\Results\DlcLotRiskResult
    {
        $reference = new DateTimeImmutable(self::REFERENCE);
        $dlc = $reference->modify(sprintf('%+d days', $joursRestantsVoulu));

        $input = new DlcLotAnalysisInput(
            stockItemId: 1,
            productId: 1,
            productDesignation: 'Yaourt à boire 1L',
            quantiteDisponible: $quantite,
            dlc: $dlc,
            vitesseVenteRetenue: $vitesse,
            confidenceVitesse: Confidence::Elevee,
            prixAchat: $prixAchat,
            seuilRatioPromotion: self::SEUIL_PROMOTION,
            seuilRatioDestockage: self::SEUIL_DESTOCKAGE,
            seuilRatioLiquidation: self::SEUIL_LIQUIDATION,
        );

        return (new DlcRiskAnalyzer)->analyser($input, $reference);
    }
}
