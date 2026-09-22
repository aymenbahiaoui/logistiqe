<?php

namespace App\Services\Logistics;

use App\Services\Logistics\Results\RotationResult;

/**
 * Computes stock rotation + ABC classification across a whole product
 * portfolio at once — ABC is inherently relative ("contribution au CA")
 * so it needs the full set to rank against.
 *
 * Input shape, keyed by an arbitrary product identifier (a string — e.g.
 * the product's `reference` or its `id` cast to string):
 *
 * array<string, array{
 *     chiffreAffaires: float,   // CA généré par ce produit sur la période analysée
 *     stockMoyen: float,        // quantité moyenne en stock sur la même période (unités)
 *     coutMoyenUnitaire: float, // coût d'achat moyen par unité
 * }>
 *
 * ## Formula choices (see final report for full rationale)
 *
 * - tauxRotation = chiffreAffaires / (stockMoyen × coutMoyenUnitaire), i.e.
 *   a *value-based* rotation (CA generated relative to the value of stock
 *   immobilized to generate it). A stricter definition would divide a
 *   cost-of-goods-sold figure by average stock value, but this input DTO
 *   (deliberately, per the mission) doesn't carry a separate COGS/units-sold
 *   figure — chiffreAffaires is what's available, and value-based rotation
 *   is a standard, defensible approximation for a TPE/PME that tracks
 *   revenue more readily than COGS.
 * - ABC thresholds: classic 80/15/5 — cumulative CA share (ranked
 *   descending) up to 80% is class A, up to 95% is class B, the rest is C.
 */
final class RotationCalculator
{
    private const SEUIL_A = 80.0;

    private const SEUIL_B = 95.0;

    /**
     * @param array<string, array{chiffreAffaires: float, stockMoyen: float, coutMoyenUnitaire: float}> $produits
     * @return array<string, RotationResult>
     */
    public function calculer(array $produits): array
    {
        if ($produits === []) {
            return [];
        }

        $totalCa = 0.0;
        foreach ($produits as $donnees) {
            $totalCa += $donnees['chiffreAffaires'];
        }

        if ($totalCa <= 0.0) {
            return $this->classerSansCa($produits);
        }

        // Rank by CA descending for the cumulative ABC thresholds.
        $ordonnes = $produits;
        uasort($ordonnes, static fn (array $a, array $b): int => $b['chiffreAffaires'] <=> $a['chiffreAffaires']);

        $unSeulProduit = count($ordonnes) === 1;

        $resultats = [];
        $cumul = 0.0;

        foreach ($ordonnes as $id => $donnees) {
            $ca = $donnees['chiffreAffaires'];
            $stockMoyen = $donnees['stockMoyen'];
            $coutUnitaire = $donnees['coutMoyenUnitaire'];

            $contribution = ($ca / $totalCa) * 100.0;
            $cumul += $contribution;

            $classe = $unSeulProduit ? 'A' : match (true) {
                $cumul <= self::SEUIL_A => 'A',
                $cumul <= self::SEUIL_B => 'B',
                default => 'C',
            };

            $valeurStock = $stockMoyen * $coutUnitaire;

            if ($valeurStock <= 0.0) {
                $resultats[$id] = new RotationResult(
                    tauxRotation: null,
                    classeABC: $classe,
                    contributionCaPourcentage: $contribution,
                    confidence: Confidence::Moyenne,
                    explication: sprintf(
                        'Ce produit contribue à %.1f%% du chiffre d\'affaires du portefeuille (classe %s). '.
                            'Le taux de rotation n\'a pas pu être calculé car le stock moyen ou le coût '.
                            'unitaire est nul.',
                        $contribution,
                        $classe,
                    ),
                );

                continue;
            }

            $tauxRotation = $ca / $valeurStock;

            $resultats[$id] = new RotationResult(
                tauxRotation: $tauxRotation,
                classeABC: $classe,
                contributionCaPourcentage: $contribution,
                confidence: Confidence::Elevee,
                explication: sprintf(
                    'Ce produit contribue à %.1f%% du chiffre d\'affaires du portefeuille (classe %s). Son '.
                        'taux de rotation est de %.2f : la valeur du stock immobilisé est renouvelée '.
                        'environ %.2f fois sur la période analysée.',
                    $contribution,
                    $classe,
                    $tauxRotation,
                    $tauxRotation,
                ),
            );
        }

        return $resultats;
    }

    /**
     * @param array<string, array{chiffreAffaires: float, stockMoyen: float, coutMoyenUnitaire: float}> $produits
     * @return array<string, RotationResult>
     */
    private function classerSansCa(array $produits): array
    {
        $resultats = [];

        foreach ($produits as $id => $donnees) {
            $valeurStock = $donnees['stockMoyen'] * $donnees['coutMoyenUnitaire'];

            $resultats[$id] = new RotationResult(
                tauxRotation: $valeurStock > 0.0 ? 0.0 : null,
                classeABC: 'C',
                contributionCaPourcentage: 0.0,
                confidence: Confidence::Faible,
                explication: 'Le chiffre d\'affaires total du portefeuille analysé est nul : aucun classement '.
                    'ABC pertinent n\'a pu être établi. Ce produit est classé C par défaut.',
            );
        }

        return $resultats;
    }
}
