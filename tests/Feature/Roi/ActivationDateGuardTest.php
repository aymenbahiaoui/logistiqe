<?php

namespace Tests\Feature\Roi;

use App\Enums\PurchaseOrderStatus;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\DlcLossHistoryEntry;
use App\Models\PurchaseOrder;
use App\Models\RoiGain;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A company that imported 6 months of historical data, activated only
 * YESTERDAY, must treat all 6 months as the "avant la plateforme" reference
 * period — never as gains to credit the platform for (business plan §15,
 * user-mandated correction: `activated_at` is the end of the first
 * successful import, never the date the imported history happens to
 * cover).
 */
class ActivationDateGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_six_months_of_imported_history_activated_yesterday_gives_a_six_month_reference_and_zero_gains_before_activation(): void
    {
        $hier = CarbonImmutable::yesterday();
        $company = Company::factory()->create(['activated_at' => $hier]);
        CompanySettings::forCompany($company->id)->fill(['company_id' => $company->id, 'majoration_commande_urgente_dh' => 300.0])->save();
        $supplier = Supplier::factory()->create(['company_id' => $company->id]);

        // 6 mois d'historique importé, ANTÉRIEUR à l'activation : 3
        // commandes urgentes (délai 2 jours) et 3 non urgentes (délai 20
        // jours), réparties sur les 6 mois précédents.
        foreach ([170, 140, 110] as $joursAvant) {
            $this->creerCommande($company, $supplier, $hier->subDays($joursAvant), 2);
        }
        foreach ([80, 50, 20] as $joursAvant) {
            $this->creerCommande($company, $supplier, $hier->subDays($joursAvant), 20);
        }

        // Depuis l'activation (hier/aujourd'hui) : uniquement des commandes
        // non urgentes — une amélioration réelle et mesurable.
        $this->creerCommande($company, $supplier, CarbonImmutable::now(), 20);

        // 6 mois d'historique de pertes DLC, tous avant l'activation :
        // aucun ne doit jamais devenir un gain.
        for ($m = 5; $m >= 0; $m--) {
            DlcLossHistoryEntry::create([
                'company_id' => $company->id,
                'mois' => $hier->copy()->subMonths($m + 1)->startOfMonth()->toDateString(),
                'valeur_a_risque_detectee' => 2000.0,
                'valeur_reellement_perdue' => 500.0,
            ]);
        }

        $this->artisan('roi:calculer', ['--company' => $company->id])->assertExitCode(0);

        // Zéro gain "perte évitée" : les 6 mois d'historique DLC sont tous
        // antérieurs à l'activation.
        $this->assertSame(0, RoiGain::where('company_id', $company->id)->where('type', 'perte_evitee')->count());

        // Le gain "économie d'achat" existe bien et sa méthode de référence
        // reflète TOUT l'historique importé de 6 mois (3 urgentes sur 6 =
        // 50%), pas seulement une fenêtre partielle.
        $gainAchat = RoiGain::where('company_id', $company->id)->where('type', 'economie_achat')->first();
        $this->assertNotNull($gainAchat);
        $this->assertEqualsWithDelta(0.5, $gainAchat->donnees_calcul['taux_urgence_reference'], 0.01);

        // Aucun gain, quel que soit son type, n'a de période antérieure au
        // mois d'activation.
        $moisActivation = $hier->startOfMonth()->toDateString();
        $this->assertSame(
            0,
            RoiGain::where('company_id', $company->id)->whereDate('periode', '<', $moisActivation)->count(),
        );
    }

    private function creerCommande(Company $company, Supplier $supplier, CarbonImmutable $dateCommande, int $delaiJours): void
    {
        PurchaseOrder::create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'date_commande' => $dateCommande,
            'date_promise' => $dateCommande->addDays($delaiJours),
            'date_reception_reelle' => null,
            'statut' => PurchaseOrderStatus::Envoyee,
        ]);
    }
}
