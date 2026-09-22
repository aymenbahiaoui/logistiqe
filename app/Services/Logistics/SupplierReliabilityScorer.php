<?php

namespace App\Services\Logistics;

use App\Services\Logistics\Results\SupplierReliabilityResult;

/**
 * Input shape, one element per past purchase order for a single supplier:
 *
 * array<array{
 *     datePromise: \DateTimeImmutable,
 *     dateReceptionReelle: ?\DateTimeImmutable, // null while still in transit / not received yet
 *     incident: bool,                            // wrong quantity, damaged goods, etc.
 * }>
 *
 * Only orders that have actually been received (dateReceptionReelle !==
 * null) feed the delay/incident statistics: an order still in transit
 * hasn't been judged late or on-time yet, and an incident (damaged goods,
 * wrong quantity) is only meaningfully assessed once the goods have
 * physically arrived.
 *
 * ## Score formula (0-100, see final report for full rationale)
 *
 * score = 100
 *       - tauxRetard        × 40  (share of received orders that were late)
 *       - retardMoyenNormalise × 30  (average lateness in days, saturating at 10 days)
 *       - tauxIncident      × 30  (share of received orders with a quality/quantity incident)
 *
 * Lateness *frequency* is weighted highest (40) because an unpredictable
 * supplier is the hardest to plan safety stock around. Average delay
 * magnitude and incident rate are weighted equally (30 each): a supplier
 * that is occasionally very late is treated as being about as risky as one
 * that occasionally sends damaged/wrong goods.
 */
final class SupplierReliabilityScorer
{
    private const POIDS_TAUX_RETARD = 40.0;

    private const POIDS_RETARD_MOYEN = 30.0;

    private const POIDS_TAUX_INCIDENT = 30.0;

    /** Beyond this many days of average lateness, the delay penalty is fully saturated. */
    private const RETARD_MOYEN_JOURS_SATURATION = 10.0;

    private const SEUIL_ECHANTILLON_FIABLE = 5;

    /**
     * @param array<array{datePromise: \DateTimeImmutable, dateReceptionReelle: ?\DateTimeImmutable, incident: bool}> $commandes
     */
    public function calculer(array $commandes): SupplierReliabilityResult
    {
        $recues = array_values(array_filter(
            $commandes,
            static fn (array $c): bool => $c['dateReceptionReelle'] !== null,
        ));

        if ($recues === []) {
            return new SupplierReliabilityResult(
                ecartMoyenJours: null,
                tauxRetard: null,
                nombreIncidents: 0,
                score: 50.0,
                confidence: Confidence::Faible,
                explication: 'Ce fournisseur n\'a pas encore d\'historique de livraisons réceptionnées. Un '.
                    'score neutre de 50/100 est retenu par défaut : toute planification de stock de sécurité '.
                    'basée dessus devrait rester prudente jusqu\'à l\'accumulation de données réelles.',
            );
        }

        $ecarts = [];
        $nombreEnRetard = 0;
        $nombreIncidents = 0;

        foreach ($recues as $commande) {
            $datePromise = $commande['datePromise']->setTime(0, 0, 0);
            $dateReception = $commande['dateReceptionReelle']->setTime(0, 0, 0);

            $ecartJours = (int) $datePromise->diff($dateReception)->days;
            if ($dateReception < $datePromise) {
                $ecartJours = -$ecartJours;
            }

            $ecarts[] = $ecartJours;

            if ($ecartJours > 0) {
                $nombreEnRetard++;
            }

            if ($commande['incident']) {
                $nombreIncidents++;
            }
        }

        $total = count($recues);
        $ecartMoyenJours = array_sum($ecarts) / $total;
        $tauxRetard = $nombreEnRetard / $total;
        $tauxIncident = $nombreIncidents / $total;

        $penaliteFrequenceRetard = $tauxRetard * self::POIDS_TAUX_RETARD;
        $penaliteRetardMoyen = min(1.0, max(0.0, $ecartMoyenJours) / self::RETARD_MOYEN_JOURS_SATURATION) * self::POIDS_RETARD_MOYEN;
        $penaliteIncidents = $tauxIncident * self::POIDS_TAUX_INCIDENT;

        $score = max(0.0, 100.0 - $penaliteFrequenceRetard - $penaliteRetardMoyen - $penaliteIncidents);

        $confidence = $total >= self::SEUIL_ECHANTILLON_FIABLE ? Confidence::Elevee : Confidence::Moyenne;

        $explication = sprintf(
            'Sur %d commande(s) réceptionnée(s), ce fournisseur a livré en moyenne avec %s, a été en retard '.
                'dans %.0f%% des cas, et a fait l\'objet de %d incident(s) qualité/quantité. Score de '.
                'fiabilité retenu : %.0f/100.%s',
            $total,
            $this->formaterEcart($ecartMoyenJours),
            $tauxRetard * 100,
            $nombreIncidents,
            $score,
            $confidence === Confidence::Moyenne
                ? ' Échantillon encore modeste (moins de '.self::SEUIL_ECHANTILLON_FIABLE.' commandes réceptionnées), à consolider avec plus d\'historique.'
                : '',
        );

        return new SupplierReliabilityResult($ecartMoyenJours, $tauxRetard, $nombreIncidents, $score, $confidence, $explication);
    }

    private function formaterEcart(float $ecartMoyenJours): string
    {
        if ($ecartMoyenJours > 0) {
            return sprintf('%.1f jour(s) de retard', $ecartMoyenJours);
        }

        if ($ecartMoyenJours < 0) {
            return sprintf('%.1f jour(s) d\'avance', abs($ecartMoyenJours));
        }

        return 'aucun écart (livraisons pile à temps en moyenne)';
    }
}
