<?php

namespace Tests\Unit\Services\Geographie;

use App\Enums\DynamiqueZone;
use App\Services\Commercial\Results\ClientEnRupture;
use App\Services\Commercial\Results\CustomerChurnResult;
use App\Services\Geographie\ZoneAnalyzer;
use App\Services\Geographie\ZoneDataInput;
use App\Services\Logistics\Confidence;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ZoneAnalyzerTest extends TestCase
{
    private ZoneAnalyzer $analyzer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->analyzer = new ZoneAnalyzer();
    }

    private function zoneVide(string $zone, float $caActuel = 0.0): ZoneDataInput
    {
        return new ZoneDataInput(
            zone: $zone,
            caActuel: $caActuel,
            caPrecedent: 0.0,
            caAnneePrecedente: null,
            nombreCommandes: 0,
            clientsActifs: 0,
            nombreLivraisons: 0,
            tauxRemplissageMoyen: null,
            attrition: new CustomerChurnResult([], 0.0),
            joursHistoriqueDisponible: 0,
        );
    }

    public function test_a_company_with_a_single_zone_has_100_percent_concentration_and_is_flagged_dependent(): void
    {
        $zone = new ZoneDataInput(
            zone: 'Casablanca',
            caActuel: 100000.0,
            caPrecedent: 90000.0,
            caAnneePrecedente: null,
            nombreCommandes: 50,
            clientsActifs: 20,
            nombreLivraisons: 10,
            tauxRemplissageMoyen: 65.0,
            attrition: new CustomerChurnResult([], 0.0),
            joursHistoriqueDisponible: 90,
        );

        $resultat = $this->analyzer->analyser([$zone], seuilCroissanceReculPourcentage: 15.0, seuilConcentrationPourcentage: 40.0, seuilSousExploitationPourcentage: 50.0);

        $this->assertEqualsWithDelta(100.0, $resultat->zones[0]->partDuCaPourcentage, 0.01);
        $this->assertEqualsWithDelta(10000.0, $resultat->indiceHerfindahlHirschman, 0.01);
        $this->assertNotNull($resultat->zoneEnDependance);
        $this->assertSame('Casablanca', $resultat->zoneEnDependance->zone);
        $this->assertSame('Casablanca', $resultat->zonePrincipale->zone);
    }

    public function test_no_sales_at_all_in_the_period_returns_an_empty_but_valid_result(): void
    {
        $resultat = $this->analyzer->analyser([], seuilCroissanceReculPourcentage: 15.0, seuilConcentrationPourcentage: 40.0, seuilSousExploitationPourcentage: 50.0);

        $this->assertSame([], $resultat->zones);
        $this->assertSame(0.0, $resultat->caTotal);
        $this->assertSame(0.0, $resultat->indiceHerfindahlHirschman);
        $this->assertNull($resultat->zonePrincipale);
        $this->assertNull($resultat->zoneEnDependance);
    }

    public function test_a_zone_with_history_but_zero_current_period_sales_is_handled_without_error(): void
    {
        $zone = new ZoneDataInput(
            zone: 'Fès',
            caActuel: 0.0,
            caPrecedent: 5000.0,
            caAnneePrecedente: null,
            nombreCommandes: 0,
            clientsActifs: 0,
            nombreLivraisons: 0,
            tauxRemplissageMoyen: null,
            attrition: new CustomerChurnResult([], 0.0),
            joursHistoriqueDisponible: 90,
        );

        $resultat = $this->analyzer->analyser([$zone], seuilCroissanceReculPourcentage: 15.0, seuilConcentrationPourcentage: 40.0, seuilSousExploitationPourcentage: 50.0);

        $this->assertSame(0.0, $resultat->zones[0]->caActuel);
        $this->assertSame(0.0, $resultat->zones[0]->panierMoyenDh);
        $this->assertSame(DynamiqueZone::Recul, $resultat->zones[0]->dynamique);
        $this->assertSame(Confidence::Faible, $resultat->zones[0]->confiance);
    }

    public function test_a_zone_without_a_reliable_n_minus_1_never_claims_elevee_confidence(): void
    {
        $zone = new ZoneDataInput(
            zone: 'Rabat',
            caActuel: 50000.0,
            caPrecedent: 48000.0,
            caAnneePrecedente: null, // pas assez d'historique
            nombreCommandes: 30,
            clientsActifs: 15,
            nombreLivraisons: 5,
            tauxRemplissageMoyen: 70.0,
            attrition: new CustomerChurnResult([], 0.0),
            joursHistoriqueDisponible: 90,
        );

        $resultat = $this->analyzer->analyser([$zone], seuilCroissanceReculPourcentage: 15.0, seuilConcentrationPourcentage: 40.0, seuilSousExploitationPourcentage: 50.0);

        $this->assertNull($resultat->zones[0]->variationVsAnneePrecedentePourcentage);
        $this->assertNotSame(Confidence::Elevee, $resultat->zones[0]->confiance);
    }

    public function test_dependency_is_only_flagged_once_the_threshold_is_actually_crossed(): void
    {
        // A: 39% of total CA — just under the 40% threshold.
        $zoneA = $this->zoneVide('Casablanca', 3900.0);
        $zoneB = $this->zoneVide('Rabat', 3800.0);
        $zoneC = $this->zoneVide('Tanger', 2300.0);
        // Give every zone enough clients so confiance/dynamique don't interfere.
        foreach ([$zoneA, $zoneB, $zoneC] as $z) {
            /* clientsActifs left at 0 deliberately — irrelevant to this assertion */
        }

        $resultat = $this->analyzer->analyser([$zoneA, $zoneB, $zoneC], seuilCroissanceReculPourcentage: 15.0, seuilConcentrationPourcentage: 40.0, seuilSousExploitationPourcentage: 50.0);

        $this->assertNull($resultat->zoneEnDependance);

        // Now A clearly crosses 40%.
        $zoneA2 = $this->zoneVide('Casablanca', 5000.0);
        $resultat2 = $this->analyzer->analyser([$zoneA2, $zoneB, $zoneC], seuilCroissanceReculPourcentage: 15.0, seuilConcentrationPourcentage: 40.0, seuilSousExploitationPourcentage: 50.0);

        $this->assertNotNull($resultat2->zoneEnDependance);
        $this->assertSame('Casablanca', $resultat2->zoneEnDependance->zone);
    }

    public function test_attrition_is_passed_through_from_customerchurndetector_without_being_recomputed(): void
    {
        $client = new ClientEnRupture(
            customerId: 7,
            customerNom: 'Épicerie Test',
            dateDernierAchat: new DateTimeImmutable('2026-08-01'),
            joursDepuisDernierAchat: 50,
            frequenceHabituelleJours: 20.0,
            volumePerduEstimeDh: 1500.0,
        );
        $attrition = new CustomerChurnResult([$client], 1500.0);

        $zone = new ZoneDataInput(
            zone: 'Marrakech',
            caActuel: 20000.0,
            caPrecedent: 19000.0,
            caAnneePrecedente: null,
            nombreCommandes: 10,
            clientsActifs: 8,
            nombreLivraisons: 3,
            tauxRemplissageMoyen: 60.0,
            attrition: $attrition,
            joursHistoriqueDisponible: 120,
        );

        $resultat = $this->analyzer->analyser([$zone], seuilCroissanceReculPourcentage: 15.0, seuilConcentrationPourcentage: 40.0, seuilSousExploitationPourcentage: 50.0);

        $this->assertSame($attrition, $resultat->zones[0]->attrition);
        $this->assertFalse($resultat->zones[0]->attrition->estVide());
        $this->assertStringContainsString('1 client', $resultat->zones[0]->explication);
    }
}
