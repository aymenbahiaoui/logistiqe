<?php

namespace Tests\Unit\Services\Inventory;

use App\Enums\StockClassificationStatus;
use App\Services\Forecasting\Results\StockoutRiskResult;
use App\Services\Inventory\StockClassificationInput;
use App\Services\Inventory\StockClassifier;
use App\Services\Logistics\Confidence;
use App\Services\Logistics\Results\ReorderPointResult;
use App\Services\Logistics\Results\RotationResult;
use App\Services\Logistics\Results\StockCoverageResult;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Pure unit tests for App\Services\Inventory\StockClassifier — no Eloquent,
 * no database: every underlying calculator result is fabricated directly as
 * a plain DTO, per this feature's documented architectural split (see the
 * class's own docblock).
 */
class StockClassifierTest extends TestCase
{
    private const SEUIL_STOCK_FAIBLE = 14;

    private const SEUIL_SURSTOCK = 120;

    private const SEUIL_DLC = 30;

    private const ROTATION_FAIBLE_CLASSE = 'C';

    /**
     * Règle métier : sans aucune condition anormale, le produit est classé
     * StockNormal (le statut par défaut).
     */
    public function test_stock_normal_when_nothing_triggers(): void
    {
        $resultat = $this->classifier()->classer($this->input(
            stockDisponible: 500.0,
            joursDeCouverture: 60.0,
            pointDeCommande: 100.0,
            classeABC: 'A',
        ));

        $this->assertSame(StockClassificationStatus::StockNormal, $resultat->statut);
        $this->assertNull($resultat->quantiteSuggeree);
    }

    /**
     * Règle métier : une couverture de stock au ou sous le seuil de "stock
     * faible" (mais le stock restant au-dessus du point de commande) classe
     * le produit StockFaible.
     */
    public function test_stock_faible_when_coverage_at_or_below_threshold(): void
    {
        $resultat = $this->classifier()->classer($this->input(
            stockDisponible: 500.0,
            joursDeCouverture: 10.0, // <= 14
            pointDeCommande: 100.0,
            classeABC: 'A',
        ));

        $this->assertSame(StockClassificationStatus::StockFaible, $resultat->statut);
        $this->assertStringContainsString('10', $resultat->raison);
    }

    /**
     * Règle métier : un stock disponible au ou sous le point de commande
     * classe le produit RisqueRupture, avec la quantité/l'échéance reprises
     * telles quelles de StockoutRiskComposer (jamais recalculées ici).
     */
    public function test_risque_rupture_when_stock_at_or_below_reorder_point(): void
    {
        $echeance = new DateTimeImmutable('2026-10-15');

        $resultat = $this->classifier()->classer($this->input(
            stockDisponible: 50.0,
            joursDeCouverture: 4.0,
            pointDeCommande: 100.0,
            classeABC: 'A',
            stockoutRisk: new StockoutRiskResult(
                risqueDetecte: true,
                joursAvantRupture: 4,
                quantiteRecommandee: 1500.0,
                dateRuptureEstimee: $echeance,
                explication: 'peu importe',
                confidence: Confidence::Elevee,
            ),
        ));

        $this->assertSame(StockClassificationStatus::RisqueRupture, $resultat->statut);
        $this->assertSame(1500.0, $resultat->quantiteSuggeree);
        $this->assertSame($echeance, $resultat->echeance);
        $this->assertStringContainsString('1 500', $resultat->actionRecommandee);
        $this->assertStringContainsString('15 octobre', $resultat->actionRecommandee);
        $this->assertEqualsWithDelta(1500.0 * 20.0, $resultat->coutEstime, 0.001);
    }

    /**
     * Règle métier : une couverture de stock au ou au-dessus du seuil de
     * surstock classe le produit Surstock.
     */
    public function test_surstock_when_coverage_at_or_above_threshold(): void
    {
        $resultat = $this->classifier()->classer($this->input(
            stockDisponible: 5000.0,
            joursDeCouverture: 150.0, // >= 120
            pointDeCommande: 100.0,
            classeABC: 'A',
        ));

        $this->assertSame(StockClassificationStatus::Surstock, $resultat->statut);
    }

    /**
     * Règle métier : une classe ABC égale ou pire que le seuil configuré
     * (par défaut 'C') classe le produit RotationFaible, dès lors qu'aucune
     * condition de priorité plus haute ne s'applique.
     */
    public function test_rotation_faible_when_abc_class_matches_configured_threshold(): void
    {
        $resultat = $this->classifier()->classer($this->input(
            stockDisponible: 500.0,
            joursDeCouverture: 60.0, // ni faible ni surstock
            pointDeCommande: 100.0,
            classeABC: 'C',
        ));

        $this->assertSame(StockClassificationStatus::RotationFaible, $resultat->statut);
    }

    /**
     * Règle métier : une classe B ne déclenche PAS RotationFaible tant que
     * le seuil configuré reste 'C' (B est une meilleure rotation que C).
     */
    public function test_rotation_faible_does_not_trigger_for_a_better_class_than_the_threshold(): void
    {
        $resultat = $this->classifier()->classer($this->input(
            stockDisponible: 500.0,
            joursDeCouverture: 60.0,
            pointDeCommande: 100.0,
            classeABC: 'B',
        ));

        $this->assertSame(StockClassificationStatus::StockNormal, $resultat->statut);
    }

    /**
     * Règle métier : un lot dont la DLC tombe dans la fenêtre d'alerte
     * classe le produit DlcProche.
     */
    public function test_dlc_proche_when_a_lot_expires_within_the_threshold(): void
    {
        $resultat = $this->classifier()->classer($this->input(
            stockDisponible: 500.0,
            joursDeCouverture: 60.0,
            pointDeCommande: 100.0,
            classeABC: 'A',
            joursAvantDlc: 5, // <= 30
        ));

        $this->assertSame(StockClassificationStatus::DlcProche, $resultat->statut);
        $this->assertSame(Confidence::Elevee, $resultat->confidence);
    }

    /**
     * Règle métier (ordre de priorité) : lorsqu'un produit remplit À LA FOIS
     * la condition DlcProche ET la condition RisqueRupture (collision réelle
     * entre deux conditions), DlcProche l'emporte — c'est la priorité la
     * plus haute documentée dans StockClassifier.
     */
    public function test_precedence_dlc_proche_wins_over_risque_rupture_on_collision(): void
    {
        $resultat = $this->classifier()->classer($this->input(
            stockDisponible: 10.0, // <= pointDeCommande : remplit aussi RisqueRupture
            joursDeCouverture: 1.0,
            pointDeCommande: 100.0,
            classeABC: 'A',
            joursAvantDlc: 2, // <= 30 : remplit DlcProche
            stockoutRisk: new StockoutRiskResult(
                risqueDetecte: true,
                joursAvantRupture: 1,
                quantiteRecommandee: 90.0,
                dateRuptureEstimee: new DateTimeImmutable('2026-09-20'),
                explication: 'peu importe',
                confidence: Confidence::Elevee,
            ),
        ));

        $this->assertSame(StockClassificationStatus::DlcProche, $resultat->statut);
    }

    /**
     * Règle métier (seuil personnalisé) : une entreprise qui relève son
     * seuil "stock faible" au-dessus de la couverture actuelle du produit
     * fait basculer ce produit de StockNormal à StockFaible, alors que le
     * même produit resterait StockNormal avec le seuil par défaut.
     */
    public function test_customized_threshold_changes_the_classification_outcome(): void
    {
        $avecSeuilParDefaut = $this->classifier()->classer($this->input(
            stockDisponible: 500.0,
            joursDeCouverture: 30.0,
            pointDeCommande: 100.0,
            classeABC: 'A',
        ));

        $this->assertSame(StockClassificationStatus::StockNormal, $avecSeuilParDefaut->statut);

        $avecSeuilPersonnalise = $this->classifier()->classer($this->input(
            stockDisponible: 500.0,
            joursDeCouverture: 30.0,
            pointDeCommande: 100.0,
            classeABC: 'A',
            seuilStockFaible: 45, // relevé au-dessus des 30 jours de couverture
        ));

        $this->assertSame(StockClassificationStatus::StockFaible, $avecSeuilPersonnalise->statut);
    }

    private function classifier(): StockClassifier
    {
        return new StockClassifier;
    }

    private function input(
        float $stockDisponible,
        ?float $joursDeCouverture,
        float $pointDeCommande,
        string $classeABC,
        ?int $joursAvantDlc = null,
        ?StockoutRiskResult $stockoutRisk = null,
        ?int $seuilStockFaible = null,
    ): StockClassificationInput {
        return new StockClassificationInput(
            stockDisponible: $stockDisponible,
            couverture: new StockCoverageResult($joursDeCouverture, Confidence::Elevee, 'peu importe'),
            pointDeCommande: new ReorderPointResult($pointDeCommande, 10.0, Confidence::Elevee, 'peu importe'),
            rotation: new RotationResult(2.0, $classeABC, 10.0, Confidence::Elevee, 'peu importe'),
            risqueRupture: $stockoutRisk ?? new StockoutRiskResult(
                risqueDetecte: false,
                joursAvantRupture: null,
                quantiteRecommandee: null,
                dateRuptureEstimee: null,
                explication: 'peu importe',
                confidence: Confidence::Elevee,
            ),
            joursAvantDlcLaPlusProche: $joursAvantDlc,
            supplierId: 1,
            prixAchat: 20.0,
            seuilStockFaibleJoursCouverture: $seuilStockFaible ?? self::SEUIL_STOCK_FAIBLE,
            seuilSurstockJoursCouverture: self::SEUIL_SURSTOCK,
            seuilDlcJoursAvantPeremption: self::SEUIL_DLC,
            rotationFaibleClasseAbc: self::ROTATION_FAIBLE_CLASSE,
        );
    }
}
