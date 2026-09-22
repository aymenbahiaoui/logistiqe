<?php

namespace App\Services\Roi;

use App\Enums\AlertStatus;
use App\Enums\MovementType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\TypeGainRoi;
use App\Models\Alert;
use App\Models\ForecastSnapshot;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Services\Logistics\Confidence;
use App\Services\Roi\Contracts\GainCalculator;
use App\Services\Roi\Results\GainCalcule;
use Carbon\CarbonImmutable;

/**
 * §2a — ruptures évitées. Ne considère QUE les alertes de type
 * 'risque_rupture' (App\Services\Alerts\Generators\ForecastAlertGenerator,
 * agent_prevision) et jamais 'stock_risque_rupture' (agent_stock) : seul le
 * premier type enregistre le niveau de stock au moment de la détection
 * (`derniere_donnees.stockDisponible`), condition indispensable au contrôle
 * "le stock n'est jamais tombé à zéro" ci-dessous ; les deux types
 * pourraient sinon compter deux fois la même rupture réellement évitée.
 *
 * ## Le contrôle "stock jamais tombé à zéro"
 *
 * Le socle ne conserve pas d'historique du niveau de stock (voir
 * docs/methodologie-roi.md) : `stock_movements` n'est alimenté aujourd'hui
 * que par les imports, jamais par les ventes ni les réceptions. Ce
 * calculateur rejoue néanmoins les mouvements RÉELLEMENT enregistrés entre
 * la détection et la réception, en partant du niveau de stock capturé PAR
 * L'ALERTE ELLE-MÊME au moment de la détection (`stockDisponible`, une
 * donnée réelle, jamais reconstituée) :
 *   - si le solde rejoué tombe à zéro ou moins à un moment de la fenêtre,
 *     aucun gain n'est compté (rupture survenue malgré la commande) ;
 *   - si aucun mouvement n'est enregistré sur la fenêtre, le gain est
 *     compté (rien ne contredit une rupture évitée) mais la confiance est
 *     plafonnée à Faible et la méthode l'indique explicitement.
 */
final class VentesRecupereesCalculator implements GainCalculator
{
    public function calculer(int $companyId, CarbonImmutable $dateReference): array
    {
        $alertes = Alert::where('company_id', $companyId)
            ->where('type', 'risque_rupture')
            ->where('statut', AlertStatus::Traitee)
            ->whereNotNull('alertable_id')
            ->where('echeance', '<=', $dateReference->toDateString())
            ->get();

        $gains = [];

        foreach ($alertes as $alerte) {
            $gain = $this->evaluerAlerte($alerte, $companyId);

            if ($gain !== null) {
                $gains[] = $gain;
            }
        }

        return $gains;
    }

    private function evaluerAlerte(Alert $alerte, int $companyId): ?GainCalcule
    {
        $stockAuDetection = $alerte->derniere_donnees['stockDisponible'] ?? null;
        $premiereDetection = $alerte->premiere_detection_le;
        $echeance = $alerte->echeance;

        if ($stockAuDetection === null || $premiereDetection === null || $echeance === null) {
            return null;
        }

        $productId = (int) $alerte->alertable_id;

        // La commande qui a réellement sauvé la situation : réceptionnée
        // avant l'échéance de rupture prévue, passée après la première
        // détection. La plus précoce qualifiante si plusieurs existent.
        $commande = PurchaseOrder::where('company_id', $companyId)
            ->where('statut', PurchaseOrderStatus::Recue)
            ->whereDate('date_commande', '>=', $premiereDetection->toDateString())
            ->whereNotNull('date_reception_reelle')
            ->whereDate('date_reception_reelle', '<=', $echeance->toDateString())
            ->whereHas('lines', fn ($q) => $q->where('product_id', $productId))
            ->orderBy('date_reception_reelle')
            ->first();

        if ($commande === null) {
            return null;
        }

        $dateReception = CarbonImmutable::parse($commande->date_reception_reelle);

        $snapshot = ForecastSnapshot::where('company_id', $companyId)
            ->where('product_id', $productId)
            ->whereDate('periode_debut', '<=', $premiereDetection->toDateString())
            ->whereDate('periode_fin', '>=', $premiereDetection->toDateString())
            ->orderByDesc('genere_le')
            ->first();

        if ($snapshot === null) {
            return null;
        }

        $produit = Product::find($productId);
        if ($produit === null) {
            return null;
        }

        $margeUnitaire = (float) $produit->prix_vente - (float) $produit->prix_achat;
        if ($margeUnitaire <= 0.0) {
            return null;
        }

        [$stockJamaisNul, $mouvementsExistent] = $this->verifierStockJamaisNul(
            $companyId,
            $productId,
            (float) $stockAuDetection,
            $premiereDetection,
            $dateReception,
        );

        if (! $stockJamaisNul) {
            return null;
        }

        $montant = max(0.0, (float) $snapshot->quantite_prevue * $margeUnitaire);
        if ($montant <= 0.0) {
            return null;
        }

        $confianceSnapshot = Confidence::tryFrom((string) $snapshot->confiance) ?? Confidence::Faible;
        $confiance = $mouvementsExistent
            ? $confianceSnapshot
            : Confidence::Faible;

        $methode = 'Ventes prévues (forecast_snapshots, prévision active à la détection) sur la fenêtre de '
            .'rupture évitée, × marge unitaire (prix de vente - prix d\'achat). Commande réceptionnée avant '
            .'l\'échéance de rupture prévue.'
            .($mouvementsExistent
                ? ''
                : ' Aucun mouvement de stock enregistré sur la fenêtre : confiance plafonnée à Faible '
                    .'(absence de vérification, pas absence de preuve).');

        return new GainCalcule(
            type: TypeGainRoi::VenteRecuperee,
            sourceType: Alert::class,
            sourceId: $alerte->id,
            montantDh: $montant,
            methode: $methode,
            donneesCalcul: [
                'product_id' => $productId,
                'stock_a_detection' => (float) $stockAuDetection,
                'quantite_prevue' => (float) $snapshot->quantite_prevue,
                'marge_unitaire_dh' => $margeUnitaire,
                'purchase_order_id' => $commande->id,
                'date_reception_reelle' => $dateReception->toDateString(),
            ],
            confiance: $confiance,
            periode: $dateReception->startOfMonth(),
        );
    }

    /**
     * Rejoue les mouvements de stock réellement enregistrés entre la
     * détection et la réception pour vérifier que le solde n'est jamais
     * tombé à zéro. Entree/Sortie sont des deltas signés ; Ajustement est
     * une remise à plat (c'est ainsi qu'il est écrit ailleurs dans ce
     * codebase — voir App\Services\Import\ImportWriter) ; Transfert ne
     * change pas le total produit (mouvement entre zones de stockage).
     *
     * @return array{0: bool, 1: bool} [stockJamaisNul, mouvementsExistent]
     */
    private function verifierStockJamaisNul(
        int $companyId,
        int $productId,
        float $stockAuDetection,
        \DateTimeInterface $premiereDetection,
        \DateTimeInterface $dateReception,
    ): array {
        $mouvements = StockMovement::where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('date_mouvement', '>=', $premiereDetection)
            ->where('date_mouvement', '<=', $dateReception)
            ->orderBy('date_mouvement')
            ->get();

        $solde = $stockAuDetection;
        $soldeMinimum = $solde;

        foreach ($mouvements as $mouvement) {
            $quantite = (float) $mouvement->quantite;

            $solde = match ($mouvement->type) {
                MovementType::Entree => $solde + $quantite,
                MovementType::Sortie => $solde - $quantite,
                MovementType::Ajustement => $quantite,
                MovementType::Transfert => $solde,
            };

            $soldeMinimum = min($soldeMinimum, $solde);
        }

        return [$soldeMinimum > 0.0, $mouvements->isNotEmpty()];
    }
}
