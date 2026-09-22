<?php

namespace App\Services\Geographie;

use App\Enums\DynamiqueZone;
use App\Services\Geographie\Results\ZoneAnalysisResult;
use App\Services\Geographie\Results\ZoneResult;
use App\Services\Logistics\Confidence;

/**
 * Business plan §11's geographic analysis, from already-aggregated
 * per-zone facts (App\Services\Geographie\ZoneDataInput — the caller,
 * App\Services\Geographie\GeographieAnalysisService, does every SQL
 * aggregation; this class is pure PHP, no Eloquent, testable in isolation
 * like every other calculator in this codebase).
 *
 * ## "Zones sous-exploitées" — the interpretation this class implements
 *
 * The spec ("peu de clients rapportés au CA moyen par client de la société,
 * ou clients présents mais panier nettement inférieur à la moyenne") is
 * implemented as TWO independent company-wide-average-relative signals
 * (either one alone is enough):
 *   - the zone's client count is well below the company's average
 *     clients-per-zone;
 *   - the zone's panier moyen (CA / nombre de commandes) is well below the
 *     company's overall panier moyen.
 * Both compare against a single configurable threshold (percentage of the
 * company average) rather than a zone's own CA-implied "expected" client
 * count — a simpler, more directly defensible reading of "peu de clients"
 * / "panier... inférieur à la moyenne" than a derived expectation formula.
 *
 * ## Confidence
 *
 * Faible when the zone has fewer than 5 active clients OR fewer than 30
 * days of history (mirrors the mission's explicit instruction) — Elevee
 * when, in addition, a genuine N-1 comparison point exists; Moyenne
 * otherwise.
 */
final class ZoneAnalyzer
{
    private const SEUIL_CA_NEGLIGEABLE_DH = 50.0;

    private const SEUIL_CLIENTS_CONFIANCE_FAIBLE = 5;

    private const SEUIL_JOURS_CONFIANCE_FAIBLE = 30;

    /**
     * @param  list<ZoneDataInput>  $zonesInput
     */
    public function analyser(
        array $zonesInput,
        float $seuilCroissanceReculPourcentage,
        float $seuilConcentrationPourcentage,
        float $seuilSousExploitationPourcentage,
    ): ZoneAnalysisResult {
        if ($zonesInput === []) {
            return new ZoneAnalysisResult(zones: [], caTotal: 0.0, indiceHerfindahlHirschman: 0.0, zonePrincipale: null, zoneEnDependance: null);
        }

        $caTotal = array_sum(array_map(fn (ZoneDataInput $z): float => $z->caActuel, $zonesInput));
        $commandesTotal = array_sum(array_map(fn (ZoneDataInput $z): int => $z->nombreCommandes, $zonesInput));
        $clientsMoyenParZone = array_sum(array_map(fn (ZoneDataInput $z): int => $z->clientsActifs, $zonesInput)) / count($zonesInput);
        $panierMoyenSociete = $commandesTotal > 0 ? $caTotal / $commandesTotal : 0.0;

        $zones = [];
        $hhi = 0.0;

        foreach ($zonesInput as $donnee) {
            $part = $caTotal > 0.0 ? ($donnee->caActuel / $caTotal) * 100.0 : 0.0;
            $hhi += $part ** 2;

            $zones[] = $this->analyserZone(
                $donnee,
                $part,
                $panierMoyenSociete,
                $clientsMoyenParZone,
                $seuilCroissanceReculPourcentage,
                $seuilSousExploitationPourcentage,
            );
        }

        usort($zones, static fn (ZoneResult $a, ZoneResult $b): int => $b->caActuel <=> $a->caActuel);

        $zonePrincipale = $zones[0] ?? null;

        $zoneEnDependance = null;
        foreach ($zones as $zone) {
            if ($zone->partDuCaPourcentage >= $seuilConcentrationPourcentage
                && ($zoneEnDependance === null || $zone->partDuCaPourcentage > $zoneEnDependance->partDuCaPourcentage)) {
                $zoneEnDependance = $zone;
            }
        }

        return new ZoneAnalysisResult(
            zones: $zones,
            caTotal: $caTotal,
            indiceHerfindahlHirschman: $hhi,
            zonePrincipale: $zonePrincipale,
            zoneEnDependance: $zoneEnDependance,
        );
    }

    private function analyserZone(
        ZoneDataInput $donnee,
        float $part,
        float $panierMoyenSociete,
        float $clientsMoyenParZone,
        float $seuilCroissanceReculPourcentage,
        float $seuilSousExploitationPourcentage,
    ): ZoneResult {
        $panierMoyenZone = $donnee->nombreCommandes > 0 ? $donnee->caActuel / $donnee->nombreCommandes : 0.0;

        $variationPeriode = $this->variation($donnee->caActuel, $donnee->caPrecedent);
        $variationAnnee = $donnee->caAnneePrecedente !== null
            ? $this->variation($donnee->caActuel, $donnee->caAnneePrecedente)
            : null;

        $dynamique = match (true) {
            $variationPeriode !== null && $variationPeriode >= $seuilCroissanceReculPourcentage => DynamiqueZone::Croissance,
            $variationPeriode !== null && $variationPeriode <= -$seuilCroissanceReculPourcentage => DynamiqueZone::Recul,
            default => DynamiqueZone::Stable,
        };

        $fraction = $seuilSousExploitationPourcentage / 100.0;
        $sousExploiteeClients = $clientsMoyenParZone > 0.0 && $donnee->clientsActifs < ($clientsMoyenParZone * $fraction);
        $sousExploiteePanier = $panierMoyenSociete > 0.0 && $panierMoyenZone < ($panierMoyenSociete * $fraction);
        $sousExploitee = $sousExploiteeClients || $sousExploiteePanier;

        $confiance = $this->confiance($donnee, $variationAnnee !== null);

        $explication = $this->expliquer($donnee, $part, $dynamique, $variationPeriode, $sousExploitee);

        return new ZoneResult(
            zone: $donnee->zone,
            caActuel: $donnee->caActuel,
            nombreCommandes: $donnee->nombreCommandes,
            clientsActifs: $donnee->clientsActifs,
            panierMoyenDh: $panierMoyenZone,
            partDuCaPourcentage: $part,
            dynamique: $dynamique,
            variationVsPeriodePrecedentePourcentage: $variationPeriode,
            variationVsAnneePrecedentePourcentage: $variationAnnee,
            sousExploitee: $sousExploitee,
            nombreLivraisons: $donnee->nombreLivraisons,
            tauxRemplissageMoyenPourcentage: $donnee->tauxRemplissageMoyen,
            attrition: $donnee->attrition,
            confiance: $confiance,
            explication: $explication,
        );
    }

    private function variation(float $actuel, ?float $reference): ?float
    {
        if ($reference === null || abs($reference) < self::SEUIL_CA_NEGLIGEABLE_DH) {
            return null;
        }

        return (($actuel - $reference) / $reference) * 100.0;
    }

    private function confiance(ZoneDataInput $donnee, bool $anneePrecedenteDisponible): Confidence
    {
        if ($donnee->clientsActifs < self::SEUIL_CLIENTS_CONFIANCE_FAIBLE
            || $donnee->joursHistoriqueDisponible < self::SEUIL_JOURS_CONFIANCE_FAIBLE) {
            return Confidence::Faible;
        }

        return $anneePrecedenteDisponible ? Confidence::Elevee : Confidence::Moyenne;
    }

    private function expliquer(
        ZoneDataInput $donnee,
        float $part,
        DynamiqueZone $dynamique,
        ?float $variationPeriode,
        bool $sousExploitee,
    ): string {
        $phrases = [sprintf(
            '%s : %s DH de chiffre d\'affaires (%.0f%% du total), %d commande(s), %d client(s) actif(s).',
            $donnee->zone,
            number_format($donnee->caActuel, 0, ',', ' '),
            $part,
            $donnee->nombreCommandes,
            $donnee->clientsActifs,
        )];

        $phrases[] = match ($dynamique) {
            DynamiqueZone::Croissance => sprintf('En croissance de %.0f%% par rapport à la période précédente.', $variationPeriode ?? 0.0),
            DynamiqueZone::Recul => sprintf('En recul de %.0f%% par rapport à la période précédente.', abs($variationPeriode ?? 0.0)),
            DynamiqueZone::Stable => 'Stable par rapport à la période précédente.',
        };

        if ($sousExploitee) {
            $phrases[] = 'Zone sous-exploitée : peu de clients ou panier moyen nettement inférieur à la moyenne.';
        }

        if (! $donnee->attrition->estVide()) {
            $phrases[] = sprintf('%d client(s) régulier(s) de cette zone n\'ont pas commandé récemment.', count($donnee->attrition->clients));
        }

        return implode(' ', $phrases);
    }
}
