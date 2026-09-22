<?php

namespace App\Services\Logistics;

use App\Services\Logistics\Results\ReorderPointResult;
use App\Services\Logistics\Results\SalesVelocityResult;
use App\Services\Logistics\Results\SupplierReliabilityResult;
use App\Services\Logistics\Support\DailySalesSeries;
use DateTimeImmutable;

/**
 * Point de commande = (vitesse de vente × délai fournisseur en jours) + stock de sécurité.
 *
 * Stock de sécurité (mode nominal) = Z × écart-type des ventes journalières
 * × sqrt(délai en jours) × facteur de fiabilité, with Z = 1.65 — the
 * standard one-tailed normal-approximation Z-score for an ~95% service
 * level (a lower target service level would use a smaller Z, e.g. 1.28 for
 * ~90%).
 */
final class ReorderPointCalculator
{
    private const Z_SCORE = 1.65;

    private const SEUIL_HISTORIQUE_COURT = 30;

    private const FENETRE_MAX_JOURS = 90;

    /**
     * @param array<array{date: DateTimeImmutable, quantite: float}> $historiqueVentesJournalier
     *        Same shape as SalesVelocityCalculator's input — used here only
     *        to derive the day-to-day variability (standard deviation) of
     *        demand, which SalesVelocityResult does not expose.
     */
    public function calculer(
        SalesVelocityResult $vitesse,
        array $historiqueVentesJournalier,
        int $delaiFournisseurJours,
        SupplierReliabilityResult $fiabilite,
        ?DateTimeImmutable $dateReference = null,
    ): ReorderPointResult {
        $dateReference = ($dateReference ?? new DateTimeImmutable())->setTime(0, 0, 0);
        $delaiFournisseurJours = max(0, $delaiFournisseurJours);

        $serie = new DailySalesSeries($historiqueVentesJournalier, $dateReference);
        $historiqueJours = $serie->historiqueEnJours();

        $historiqueInsuffisant = $historiqueJours < self::SEUIL_HISTORIQUE_COURT;
        $fournisseurSansHistorique = $fiabilite->score === null;

        if ($historiqueInsuffisant || $fournisseurSansHistorique) {
            return $this->modeDegrade($vitesse, $delaiFournisseurJours, $historiqueInsuffisant, $fournisseurSansHistorique);
        }

        $n = min($historiqueJours, self::FENETRE_MAX_JOURS);
        $ecartType = $this->ecartType($serie->serieCalendaire($n));

        $baseSecurite = self::Z_SCORE * $ecartType * sqrt($delaiFournisseurJours);

        // Facteur de fiabilité : un score de 100 (fournisseur parfait) ne
        // majore pas le stock de sécurité (facteur 1.0) ; un score de 0
        // (fournisseur totalement peu fiable) le double (facteur 2.0).
        // Choix linéaire simple et explicite plutôt qu'une courbe plus
        // sophistiquée, suffisant pour guider une décision TPE/PME.
        $facteurFiabilite = 2.0 - ($fiabilite->score / 100.0);

        $stockSecurite = $baseSecurite * $facteurFiabilite;
        $pointDeCommande = ($vitesse->vitesseRetenue * $delaiFournisseurJours) + $stockSecurite;

        $confidence = Confidence::laPlusFaible($vitesse->confidence, $fiabilite->confidence);

        $explication = $this->expliquerNominal($vitesse, $delaiFournisseurJours, $ecartType, $facteurFiabilite, $stockSecurite, $pointDeCommande);

        return new ReorderPointResult($pointDeCommande, $stockSecurite, $confidence, $explication);
    }

    private function modeDegrade(
        SalesVelocityResult $vitesse,
        int $delaiFournisseurJours,
        bool $historiqueInsuffisant,
        bool $fournisseurSansHistorique,
    ): ReorderPointResult {
        // Flat fallback: a fixed number of days of velocity as safety
        // stock. More days when data is sparse on both fronts, fewer when
        // only one side is missing — a defensible, simple rule when a
        // proper statistical safety stock can't be trusted.
        $joursDeSecurite = match (true) {
            $historiqueInsuffisant && $fournisseurSansHistorique => 7,
            $historiqueInsuffisant => 6,
            default => 5, // fournisseur sans historique seulement
        };

        $stockSecurite = $joursDeSecurite * $vitesse->vitesseRetenue;
        $pointDeCommande = ($vitesse->vitesseRetenue * $delaiFournisseurJours) + $stockSecurite;

        $raisons = [];
        if ($historiqueInsuffisant) {
            $raisons[] = 'l\'historique de ventes est trop court pour calculer une variabilité fiable';
        }
        if ($fournisseurSansHistorique) {
            $raisons[] = 'le fournisseur n\'a pas encore d\'historique de livraisons';
        }

        $explication = sprintf(
            'Mode simplifié : %s. Le stock de sécurité est fixé forfaitairement à %d jour(s) de vitesse de '.
                'vente (%.2f unités/jour), soit %.2f unités, plutôt que calculé statistiquement. Le point de '.
                'commande résultant est de %.2f unités pour un délai fournisseur de %d jour(s).',
            implode(' et ', $raisons),
            $joursDeSecurite,
            $vitesse->vitesseRetenue,
            $stockSecurite,
            $pointDeCommande,
            $delaiFournisseurJours,
        );

        if ($vitesse->vitesseRetenue <= 0.0) {
            $explication .= ' Aucune consommation n\'a été observée pour ce produit : le point de commande se limite au stock de sécurité.';
        }

        return new ReorderPointResult($pointDeCommande, $stockSecurite, Confidence::Faible, $explication);
    }

    /**
     * @param array<int, float> $valeurs
     */
    private function ecartType(array $valeurs): float
    {
        $n = count($valeurs);

        if ($n === 0) {
            return 0.0;
        }

        $moyenne = array_sum($valeurs) / $n;
        $sommeCarres = 0.0;

        foreach ($valeurs as $v) {
            $sommeCarres += ($v - $moyenne) ** 2;
        }

        // Population standard deviation: the observed days are treated as
        // the whole population of interest (the actual recent history), not
        // as a sample drawn from a larger unknown population.
        return sqrt($sommeCarres / $n);
    }

    private function expliquerNominal(
        SalesVelocityResult $vitesse,
        int $delaiFournisseurJours,
        float $ecartType,
        float $facteurFiabilite,
        float $stockSecurite,
        float $pointDeCommande,
    ): string {
        if ($delaiFournisseurJours === 0) {
            return sprintf(
                'Le délai fournisseur est nul : le point de commande se limite au stock de sécurité de %.2f '.
                    'unités (variabilité des ventes : écart-type de %.2f unités/jour, majoré de %.0f%% pour '.
                    'tenir compte de la fiabilité du fournisseur).',
                $stockSecurite,
                $ecartType,
                ($facteurFiabilite - 1) * 100,
            );
        }

        return sprintf(
            'Avec une vitesse de vente retenue de %.2f unités/jour et un délai fournisseur de %d jour(s), le '.
                'point de commande est de %.2f unités, dont %.2f unités de stock de sécurité (écart-type des '.
                'ventes journalières de %.2f, majoré de %.0f%% en fonction de la fiabilité du fournisseur).',
            $vitesse->vitesseRetenue,
            $delaiFournisseurJours,
            $pointDeCommande,
            $stockSecurite,
            $ecartType,
            ($facteurFiabilite - 1) * 100,
        );
    }
}
