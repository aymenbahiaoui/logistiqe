<?php

namespace Tests\Unit\Services\Commercial;

use App\Enums\ActionCommerciale;
use App\Enums\DlcEscalationLevel;
use App\Services\Commercial\CommercialActionRecommender;
use App\Services\Commercial\CommercialContextInput;
use App\Services\Commercial\Results\ClientEnRupture;
use App\Services\Commercial\Results\CustomerChurnResult;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class CommercialActionRecommenderTest extends TestCase
{
    private CommercialActionRecommender $recommender;

    private DateTimeImmutable $dateReference;

    protected function setUp(): void
    {
        parent::setUp();

        $this->recommender = new CommercialActionRecommender();
        $this->dateReference = new DateTimeImmutable('2026-09-21');
    }

    private function contexte(array $overrides = []): CommercialContextInput
    {
        $defaults = [
            'niveauDlcLePlusUrgent' => null,
            'rotationQuasiNulle' => false,
            'couvertureJours' => null,
            'margeActuellePourcentage' => null,
            'referencesGammeEnBaisseCount' => 0,
            'zoneConcentreeEnBaisse' => null,
            'canalConcentreEnBaisse' => null,
            'churn' => new CustomerChurnResult([], 0.0),
            'montantRealiseePeriodeDh' => 10000.0,
        ];

        $args = array_merge($defaults, $overrides);

        return new CommercialContextInput(...$args);
    }

    /**
     * The DLC-at-Promotion path is the only one that reaches
     * reductionTarifaire() without first requiring "marge confortable"
     * (rule 6's own gate), so it's the path that can actually exercise a
     * genuine marge-driven clamp.
     */
    public function test_discount_is_clamped_by_marge_minimale_not_the_full_souhaitee_amount(): void
    {
        $contexte = $this->contexte([
            'niveauDlcLePlusUrgent' => DlcEscalationLevel::Promotion,
            'margeActuellePourcentage' => 17.0,
        ]);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertSame(ActionCommerciale::ReductionTarifaire, $resultat->action);
        $this->assertEqualsWithDelta(2.0, $resultat->remiseProposeePourcentage, 0.01);
        $this->assertNotNull($resultat->contrainteAppliquee);
        $this->assertStringContainsString('marge minimale', $resultat->contrainteAppliquee);
    }

    public function test_discount_clamped_to_zero_switches_to_a_free_action(): void
    {
        $contexte = $this->contexte([
            'niveauDlcLePlusUrgent' => DlcEscalationLevel::Promotion,
            'margeActuellePourcentage' => 15.0, // exactly at the floor: zero headroom
        ]);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertNotSame(ActionCommerciale::ReductionTarifaire, $resultat->action);
        $this->assertFalse($resultat->action->estPayante());
        $this->assertNotNull($resultat->contrainteAppliquee);
    }

    public function test_exhausted_budget_switches_to_a_free_action(): void
    {
        $contexte = $this->contexte([
            'niveauDlcLePlusUrgent' => DlcEscalationLevel::Promotion,
            'margeActuellePourcentage' => 40.0, // ample margin, no marge-based clamp
        ]);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 0.0, dateReference: $this->dateReference);

        $this->assertNotSame(ActionCommerciale::ReductionTarifaire, $resultat->action);
        $this->assertFalse($resultat->action->estPayante());
        $this->assertNotNull($resultat->contrainteAppliquee);
        $this->assertStringContainsString('udget', $resultat->contrainteAppliquee);
    }

    public function test_dlc_liquidation_is_never_contradicted_even_with_other_signals_present(): void
    {
        $contexte = $this->contexte([
            'niveauDlcLePlusUrgent' => DlcEscalationLevel::Liquidation,
            'referencesGammeEnBaisseCount' => 5, // would otherwise trigger LotPromotionnel
            'zoneConcentreeEnBaisse' => 'Casablanca', // would otherwise trigger AnimationCommerciale
        ]);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertSame(ActionCommerciale::Liquidation, $resultat->action);
    }

    public function test_dlc_destockage_also_recommends_liquidation(): void
    {
        $contexte = $this->contexte(['niveauDlcLePlusUrgent' => DlcEscalationLevel::Destockage]);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertSame(ActionCommerciale::Liquidation, $resultat->action);
    }

    public function test_rotation_quasi_nulle_without_dlc_recommends_liquidation(): void
    {
        $contexte = $this->contexte(['rotationQuasiNulle' => true]);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertSame(ActionCommerciale::Liquidation, $resultat->action);
    }

    public function test_gamme_siblings_in_decline_recommends_lot_promotionnel(): void
    {
        $contexte = $this->contexte(['referencesGammeEnBaisseCount' => 3]);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertSame(ActionCommerciale::LotPromotionnel, $resultat->action);
    }

    public function test_concentrated_zone_recommends_targeted_animation(): void
    {
        $contexte = $this->contexte(['zoneConcentreeEnBaisse' => 'Marrakech']);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertSame(ActionCommerciale::AnimationCommerciale, $resultat->action);
        $this->assertStringContainsString('Marrakech', $resultat->raison);
    }

    public function test_churned_customers_recommend_relance_clients_with_the_list_attached(): void
    {
        $client = new ClientEnRupture(
            customerId: 42,
            customerNom: 'Épicerie Al Amal',
            dateDernierAchat: $this->dateReference->modify('-50 days'),
            joursDepuisDernierAchat: 50,
            frequenceHabituelleJours: 20.0,
            volumePerduEstimeDh: 3000.0,
        );
        $contexte = $this->contexte(['churn' => new CustomerChurnResult([$client], 3000.0)]);

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertSame(ActionCommerciale::RelanceClients, $resultat->action);
        $this->assertCount(1, $resultat->clientsARelancer);
        $this->assertSame('Épicerie Al Amal', $resultat->clientsARelancer[0]->customerNom);
    }

    public function test_no_specific_signal_falls_back_to_animation_commerciale(): void
    {
        $contexte = $this->contexte();

        $resultat = $this->recommender->recommander($contexte, margeMinimalePourcentage: 15.0, remiseMaximalePourcentage: 30.0, budgetPromotionnelRestantDh: 100000.0, dateReference: $this->dateReference);

        $this->assertSame(ActionCommerciale::AnimationCommerciale, $resultat->action);
    }
}
