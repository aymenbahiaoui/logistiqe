<?php

namespace Tests\Unit\Services\Commercial;

use App\Enums\SituationSousPerformance;
use App\Services\Commercial\ObjectifPeriodeInput;
use App\Services\Commercial\SousPerformanceAnalyzer;
use App\Services\Forecasting\EcartAnalyzer;
use App\Services\Forecasting\UnderperformanceDetector;
use PHPUnit\Framework\TestCase;

class SousPerformanceAnalyzerTest extends TestCase
{
    private SousPerformanceAnalyzer $analyzer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->analyzer = new SousPerformanceAnalyzer(new UnderperformanceDetector(), new EcartAnalyzer());
    }

    /** Flat, unchanging weekly sales — never a historique decline. */
    private function ventesStables(): array
    {
        return [100.0, 100.0, 100.0, 100.0];
    }

    /** Two healthy weeks then two weeks clearly below the 15% threshold. */
    private function ventesEnBaisse(): array
    {
        return [100.0, 100.0, 20.0, 20.0];
    }

    public function test_no_objectif_falls_back_to_historique_without_failing(): void
    {
        $resultat = $this->analyzer->analyser(
            libelle: 'Produit X',
            ventesHebdomadaires: $this->ventesEnBaisse(),
            seuilBaisseSignificativePourcentage: 15.0,
            seuilBaisseDureeSemaines: 2,
            quantiteRealiseePeriode: 0.0,
            montantRealiseePeriodeDh: 0.0,
            objectif: null,
            seuilRetardObjectifPourcentage: 20.0,
            ecartVsPrevisionPourcentage: null,
            seuilDecrochagePrevisionPourcentage: 20.0,
        );

        $this->assertSame(SituationSousPerformance::BaisseHistorique, $resultat->situation);
        $this->assertNull($resultat->tauxAtteinteObjectifPourcentage);
        $this->assertTrue($resultat->historique->enDeclin);
    }

    public function test_objectif_atteint_and_no_other_signal_produces_aucune(): void
    {
        $objectif = new ObjectifPeriodeInput(
            quantiteCible: null,
            montantCibleDh: 100000.0,
            joursEcoulesDansLaPeriode: 30,
            joursTotalPeriode: 30,
        );

        $resultat = $this->analyzer->analyser(
            libelle: 'Produit X',
            ventesHebdomadaires: $this->ventesStables(),
            seuilBaisseSignificativePourcentage: 15.0,
            seuilBaisseDureeSemaines: 2,
            quantiteRealiseePeriode: 1000.0,
            montantRealiseePeriodeDh: 100000.0, // 100% of objectif
            objectif: $objectif,
            seuilRetardObjectifPourcentage: 20.0,
            ecartVsPrevisionPourcentage: null,
            seuilDecrochagePrevisionPourcentage: 20.0,
        );

        $this->assertSame(SituationSousPerformance::Aucune, $resultat->situation);
        $this->assertEqualsWithDelta(100.0, $resultat->tauxAtteinteObjectifPourcentage, 0.01);
    }

    public function test_objectif_manque_alone_produces_retard_objectif(): void
    {
        $objectif = new ObjectifPeriodeInput(
            quantiteCible: null,
            montantCibleDh: 100000.0,
            joursEcoulesDansLaPeriode: 30,
            joursTotalPeriode: 30,
        );

        $resultat = $this->analyzer->analyser(
            libelle: 'Produit X',
            ventesHebdomadaires: $this->ventesStables(),
            seuilBaisseSignificativePourcentage: 15.0,
            seuilBaisseDureeSemaines: 2,
            quantiteRealiseePeriode: 500.0,
            montantRealiseePeriodeDh: 50000.0, // 50% of objectif, well under (100-20)%
            objectif: $objectif,
            seuilRetardObjectifPourcentage: 20.0,
            ecartVsPrevisionPourcentage: null,
            seuilDecrochagePrevisionPourcentage: 20.0,
        );

        $this->assertSame(SituationSousPerformance::RetardObjectif, $resultat->situation);
        $this->assertEqualsWithDelta(50.0, $resultat->tauxAtteinteObjectifPourcentage, 0.01);
        $this->assertFalse($resultat->historique->enDeclin);
    }

    /**
     * THE pro-rata test: on day 3 of a 30-day month, realizing exactly 10%
     * of the FULL monthly objectif is 100% of the pro-rata'd (1/10th)
     * objectif — comparing against the full objectif would wrongly flag
     * "retard", pro-rata correctly does not.
     */
    public function test_pro_rata_early_in_the_month_does_not_falsely_flag_retard(): void
    {
        $objectif = new ObjectifPeriodeInput(
            quantiteCible: null,
            montantCibleDh: 300000.0,
            joursEcoulesDansLaPeriode: 3,
            joursTotalPeriode: 30,
        );

        $resultat = $this->analyzer->analyser(
            libelle: 'Produit X',
            ventesHebdomadaires: $this->ventesStables(),
            seuilBaisseSignificativePourcentage: 15.0,
            seuilBaisseDureeSemaines: 2,
            quantiteRealiseePeriode: 100.0,
            montantRealiseePeriodeDh: 30000.0, // exactly 1/10th of 300 000 — on pace
            objectif: $objectif,
            seuilRetardObjectifPourcentage: 20.0,
            ecartVsPrevisionPourcentage: null,
            seuilDecrochagePrevisionPourcentage: 20.0,
        );

        $this->assertSame(SituationSousPerformance::Aucune, $resultat->situation);
        $this->assertEqualsWithDelta(100.0, $resultat->tauxAtteinteObjectifPourcentage, 0.01);
    }

    public function test_two_signals_together_produce_combinaison(): void
    {
        $objectif = new ObjectifPeriodeInput(
            quantiteCible: null,
            montantCibleDh: 100000.0,
            joursEcoulesDansLaPeriode: 30,
            joursTotalPeriode: 30,
        );

        $resultat = $this->analyzer->analyser(
            libelle: 'Produit X',
            ventesHebdomadaires: $this->ventesEnBaisse(),
            seuilBaisseSignificativePourcentage: 15.0,
            seuilBaisseDureeSemaines: 2,
            quantiteRealiseePeriode: 500.0,
            montantRealiseePeriodeDh: 50000.0,
            objectif: $objectif,
            seuilRetardObjectifPourcentage: 20.0,
            ecartVsPrevisionPourcentage: null,
            seuilDecrochagePrevisionPourcentage: 20.0,
        );

        $this->assertSame(SituationSousPerformance::Combinaison, $resultat->situation);
        $this->assertSame(\App\Enums\AlertLevel::ActionRequise, $resultat->situation->gravite());
    }

    public function test_decrochage_prevision_alone_is_detected(): void
    {
        $resultat = $this->analyzer->analyser(
            libelle: 'Produit X',
            ventesHebdomadaires: $this->ventesStables(),
            seuilBaisseSignificativePourcentage: 15.0,
            seuilBaisseDureeSemaines: 2,
            quantiteRealiseePeriode: 0.0,
            montantRealiseePeriodeDh: 0.0,
            objectif: null,
            seuilRetardObjectifPourcentage: 20.0,
            ecartVsPrevisionPourcentage: -35.0,
            seuilDecrochagePrevisionPourcentage: 20.0,
        );

        $this->assertSame(SituationSousPerformance::DecrochagePrevision, $resultat->situation);
    }
}
