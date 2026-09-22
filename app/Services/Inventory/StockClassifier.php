<?php

namespace App\Services\Inventory;

use App\Enums\StockClassificationStatus;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Services\Inventory\Results\StockClassificationResult;
use App\Services\Logistics\Confidence;

/**
 * Decides the single applicable Agent Stock classification status for one
 * product, from already-computed App\Services\Logistics /
 * App\Services\Forecasting results (see StockClassificationInput). Pure
 * PHP, no Eloquent — the caller (an Eloquent-aware job, see
 * App\Jobs\RecalculateStockClassification) assembles the input DTO. This
 * mirrors the architectural split already used by
 * App\Services\Forecasting\StockoutRiskComposer and
 * App\Console\Commands\RunForecastCommand: pure decision logic here,
 * Eloquent plumbing elsewhere.
 *
 * ## Precedence order (a product gets exactly ONE status, never several)
 *
 * DlcProche > RisqueRupture > StockFaible > Surstock > RotationFaible >
 * StockNormal (fallback).
 *
 * Rationale: DLC and stockout risk are both time-critical (a short,
 * hard deadline) AND costly to ignore (written-off stock / lost sales), so
 * they are checked first and win outright over the softer, slower-moving
 * signals. Between the two, DlcProche is checked first: an expiring lot's
 * "deadline" (days to DLC) is a hard, un-negotiable fact, whereas a
 * stockout's timeline can still be influenced (rush order, safety stock) —
 * so an imminent, otherwise-unactionable expiry is treated as the single
 * most urgent thing to surface. StockFaible is an early warning ahead of a
 * possible future RisqueRupture, so it's checked right after RisqueRupture.
 * Surstock and RotationFaible are cash-efficiency signals with no hard
 * deadline, so they rank last before the StockNormal fallback.
 */
final class StockClassifier
{
    public function classer(StockClassificationInput $input): StockClassificationResult
    {
        if ($input->joursAvantDlcLaPlusProche !== null
            && $input->joursAvantDlcLaPlusProche <= $input->seuilDlcJoursAvantPeremption) {
            return $this->dlcProche($input);
        }

        if ($input->stockDisponible <= $input->pointDeCommande->pointDeCommande) {
            return $this->risqueRupture($input);
        }

        $jours = $input->couverture->joursDeCouverture;

        // $jours is null when coverage genuinely can't be computed (stock
        // available but no recent sales velocity to divide it by — see
        // StockCoverageResult) — StockFaible/Surstock simply don't apply in
        // that case rather than guessing; RotationFaible/StockNormal are
        // still evaluated below.
        if ($jours !== null && $jours <= $input->seuilStockFaibleJoursCouverture) {
            return $this->stockFaible($input, $jours);
        }

        if ($jours !== null && $jours >= $input->seuilSurstockJoursCouverture) {
            return $this->surstock($input, $jours);
        }

        if ($this->rotationEstFaible($input)) {
            return $this->rotationFaible($input);
        }

        return $this->stockNormal($input);
    }

    private function dlcProche(StockClassificationInput $input): StockClassificationResult
    {
        $jours = $input->joursAvantDlcLaPlusProche;

        return new StockClassificationResult(
            statut: StockClassificationStatus::DlcProche,
            raison: sprintf(
                'Au moins un lot de ce produit atteint sa date limite de consommation dans %d jour(s), '.
                    'sous le seuil d\'alerte de %d jours. Passé ce délai, ce lot ne sera plus vendable : '.
                    'perte sèche si rien n\'est fait.',
                $jours,
                $input->seuilDlcJoursAvantPeremption,
            ),
            actionRecommandee: 'Organiser un déstockage prioritaire (promotion, mise en avant en caisse) pour '.
                'écouler ce lot avant péremption.',
            echeance: null,
            quantiteSuggeree: null,
            fournisseurSuggereId: $input->supplierId,
            coutEstime: null,
            // A DLC is an exact, recorded fact, not a statistical estimate
            // like the other calculators' outputs — always Elevee.
            confidence: Confidence::Elevee,
        );
    }

    private function risqueRupture(StockClassificationInput $input): StockClassificationResult
    {
        $risque = $input->risqueRupture;

        // StockoutRiskComposer's own trigger condition (coverage within the
        // 90-day alert horizon) is almost always true whenever this branch
        // is reached (stock at/below the reorder point implies low or zero
        // coverage), so risqueDetecte is normally true here. The direct
        // formula below is a defensive fallback for the narrow theoretical
        // edge case where it isn't (e.g. coverage couldn't be computed at
        // all) — it is the EXACT SAME max(0, pointDeCommande -
        // stockDisponible) formula StockoutRiskComposer itself uses
        // internally, so the number this feature shows can never disagree
        // with the one App\Services\Forecasting already shows elsewhere for
        // the same product.
        $quantite = $risque->risqueDetecte
            ? $risque->quantiteRecommandee
            : max(0.0, $input->pointDeCommande->pointDeCommande - $input->stockDisponible);

        $echeance = $risque->risqueDetecte ? $risque->dateRuptureEstimee : null;

        $echeanceTxt = $echeance !== null ? ' avant le '.FrenchDateFormatter::jourMois($echeance) : '';
        $fournisseurTxt = $input->supplierId !== null ? ' auprès du fournisseur habituel' : '';

        $action = $quantite !== null
            ? sprintf(
                'Passer une commande de %s unités%s%s.',
                number_format($quantite, 0, ',', ' '),
                $echeanceTxt,
                $fournisseurTxt,
            )
            : 'Passer une commande de réapprovisionnement dès que possible.';

        $coutEstime = $quantite !== null ? $quantite * $input->prixAchat : null;

        return new StockClassificationResult(
            statut: StockClassificationStatus::RisqueRupture,
            raison: sprintf(
                'Le stock disponible (%s unités) est au niveau ou en dessous du point de commande (%s unités). '.
                    'Sans réapprovisionnement, ce produit sera en rupture, avec un risque de vente perdue.',
                number_format($input->stockDisponible, 0, ',', ' '),
                number_format($input->pointDeCommande->pointDeCommande, 0, ',', ' '),
            ),
            actionRecommandee: $action,
            echeance: $echeance,
            quantiteSuggeree: $quantite,
            fournisseurSuggereId: $input->supplierId,
            coutEstime: $coutEstime,
            confidence: $risque->confidence,
        );
    }

    private function stockFaible(StockClassificationInput $input, float $jours): StockClassificationResult
    {
        return new StockClassificationResult(
            statut: StockClassificationStatus::StockFaible,
            raison: sprintf(
                'Le stock actuel ne couvre plus que %s jour(s) de ventes, en dessous du seuil de %d jours. '.
                    'Sans action, ce produit risque de basculer en risque de rupture.',
                number_format($jours, 1),
                $input->seuilStockFaibleJoursCouverture,
            ),
            actionRecommandee: 'Surveiller ce produit de près et préparer un réapprovisionnement avant qu\'il '.
                'n\'atteigne le point de commande.',
            echeance: null,
            quantiteSuggeree: null,
            fournisseurSuggereId: $input->supplierId,
            coutEstime: null,
            confidence: $input->couverture->confidence,
        );
    }

    private function surstock(StockClassificationInput $input, float $jours): StockClassificationResult
    {
        return new StockClassificationResult(
            statut: StockClassificationStatus::Surstock,
            raison: sprintf(
                'Le stock actuel couvre %s jour(s) de ventes, largement au-dessus du seuil de surstock de %d jours. '.
                    'Ce surplus immobilise inutilement de la trésorerie.',
                number_format($jours, 1),
                $input->seuilSurstockJoursCouverture,
            ),
            actionRecommandee: 'Réduire les prochaines commandes pour ce produit afin de laisser le stock '.
                's\'écouler naturellement.',
            echeance: null,
            quantiteSuggeree: null,
            fournisseurSuggereId: $input->supplierId,
            coutEstime: null,
            confidence: $input->couverture->confidence,
        );
    }

    private function rotationEstFaible(StockClassificationInput $input): bool
    {
        return $this->rangAbc($input->rotation->classeABC) >= $this->rangAbc($input->rotationFaibleClasseAbc);
    }

    /**
     * A > B > C in rotation quality: A is the best-rotating class (rang 0),
     * C the worst (rang 2). "matches or exceeds" the configured threshold
     * class means being that class OR WORSE (a higher rang).
     */
    private function rangAbc(string $classe): int
    {
        return match ($classe) {
            'A' => 0,
            'B' => 1,
            default => 2, // 'C', and any unexpected value, treated as worst-case.
        };
    }

    private function rotationFaible(StockClassificationInput $input): StockClassificationResult
    {
        return new StockClassificationResult(
            statut: StockClassificationStatus::RotationFaible,
            raison: sprintf(
                'Ce produit est classé %s (rotation faible) : il contribue peu au chiffre d\'affaires par '.
                    'rapport à la valeur de stock qu\'il immobilise.',
                $input->rotation->classeABC,
            ),
            actionRecommandee: 'Mettre en place une action commerciale (promotion, mise en avant) pour accélérer '.
                'l\'écoulement de ce produit et libérer la trésorerie immobilisée.',
            echeance: null,
            quantiteSuggeree: null,
            fournisseurSuggereId: $input->supplierId,
            coutEstime: null,
            confidence: $input->rotation->confidence,
        );
    }

    private function stockNormal(StockClassificationInput $input): StockClassificationResult
    {
        return new StockClassificationResult(
            statut: StockClassificationStatus::StockNormal,
            raison: 'Le stock actuel est à un niveau normal : ni risque de rupture, ni surstock, ni rotation '.
                'faible détecté.',
            actionRecommandee: 'Poursuivre la surveillance normale de ce produit.',
            echeance: null,
            quantiteSuggeree: null,
            fournisseurSuggereId: $input->supplierId,
            coutEstime: null,
            confidence: $input->couverture->confidence,
        );
    }
}
