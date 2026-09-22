<?php

namespace App\Services\Logistics;

use App\Services\Logistics\Results\SalesVelocityResult;
use App\Services\Logistics\Support\DailySalesSeries;
use DateTimeImmutable;

/**
 * Computes daily sales-velocity figures for a single product from a plain
 * array of daily sales facts. Pure PHP: no Eloquent, no HTTP — pass whatever
 * plain data a controller, a job, or an Artisan command has assembled.
 *
 * Input shape (documented rather than typed via a class, kept intentionally
 * simple so any caller can build it from a query result, a CSV import,
 * etc.):
 *
 * array<array{
 *     date: DateTimeImmutable,  // calendar day the sale(s) happened on
 *     quantite: float,          // quantity sold that day (summed if this
 *                                // product had several sale rows same day)
 * }>
 *
 * Multiple entries for the same calendar date are summed together
 * automatically; a calendar day with no entry at all is treated as a
 * zero-sales day (see the zero-activity-day policy below).
 *
 * ## Judgment calls made here (see final report for the full rationale)
 *
 * 1. Recency weighting for `vitesseRetenue`: exponential decay per calendar
 *    day of distance from "today" (DECAY = 0.9). A day 7 days ago carries
 *    roughly 0.9^7 ≈ 48% of today's weight; a day 30 days ago carries
 *    roughly 4%. This blends recent signal without completely discarding
 *    older history, and reacts to a genuine trend change within one to two
 *    weeks without being noisy day-to-day.
 *
 * 2. Zero-activity-day exclusion (ambiguous, business judgment call): with
 *    at least 30 days of *available history* (from the first recorded sale
 *    to the reference date), zero-sales calendar days are kept in every
 *    average's denominator — they are real information about a slow-moving
 *    product. With less than 30 days of history, zero-sales days are
 *    excluded from the denominator instead, because a handful of them could
 *    just be sampling noise on a very small history; this is stated
 *    explicitly in `explication` so a manager isn't misled by a figure that
 *    was quietly computed over a shrunken sample.
 *
 * 3. `perDayN` is null (not 0.0) whenever fewer than N calendar days have
 *    elapsed since the first recorded sale — there hasn't been enough
 *    calendar time to even attempt that window, which is different from a
 *    window that was computed and genuinely came out to 0.0.
 */
final class SalesVelocityCalculator
{
    private const DECAY = 0.9;

    /**
     * The blended "vitesseRetenue" figure never looks further back than
     * this many calendar days, so very old history doesn't dominate the
     * current answer.
     */
    private const FENETRE_MAX_JOURS = 90;

    /**
     * Below this many calendar days of available history, figures are
     * considered provisional (confidence Faible) and the zero-activity-day
     * exclusion policy kicks in.
     */
    private const SEUIL_HISTORIQUE_COURT = 30;

    /**
     * @param array<array{date: DateTimeImmutable, quantite: float}> $faits
     */
    public function calculer(array $faits, ?DateTimeImmutable $dateReference = null): SalesVelocityResult
    {
        $dateReference = ($dateReference ?? new DateTimeImmutable())->setTime(0, 0, 0);
        $serie = new DailySalesSeries($faits, $dateReference);

        if ($serie->estVide()) {
            return new SalesVelocityResult(
                perDay7: null,
                perDay30: null,
                perDay90: null,
                vitesseRetenue: 0.0,
                confidence: Confidence::Faible,
                explication: 'Ce produit est nouveau : aucun historique de ventes n\'est disponible pour le '.
                    'moment. La vitesse de vente est provisoirement fixée à 0.',
            );
        }

        $historiqueJours = $serie->historiqueEnJours();
        $degrade = $historiqueJours < self::SEUIL_HISTORIQUE_COURT;

        // Zero-activity-day exclusion policy — see class docblock point 2.
        $exclureJoursSansVente = $degrade;

        $perDay7 = $this->moyenneFenetre($serie, 7, $historiqueJours, $exclureJoursSansVente);
        $perDay30 = $this->moyenneFenetre($serie, 30, $historiqueJours, $exclureJoursSansVente);
        $perDay90 = $this->moyenneFenetre($serie, 90, $historiqueJours, $exclureJoursSansVente);

        $vitesseRetenue = $this->vitessePonderee($serie, $historiqueJours, $exclureJoursSansVente);

        $confidence = match (true) {
            $degrade => Confidence::Faible,
            $historiqueJours < 90 => Confidence::Moyenne,
            default => Confidence::Elevee,
        };

        $explication = $this->expliquer($degrade, $historiqueJours, $perDay7, $perDay30, $perDay90, $vitesseRetenue, $exclureJoursSansVente);

        return new SalesVelocityResult($perDay7, $perDay30, $perDay90, $vitesseRetenue, $confidence, $explication);
    }

    private function moyenneFenetre(DailySalesSeries $serie, int $fenetre, int $historiqueJours, bool $exclureJoursSansVente): ?float
    {
        if ($historiqueJours < $fenetre) {
            // Not enough calendar time has passed since the first sale to
            // even attempt this window.
            return null;
        }

        if ($exclureJoursSansVente) {
            $actifs = $serie->serieJoursActifs($fenetre);

            if ($actifs === []) {
                return 0.0;
            }

            return array_sum($actifs) / count($actifs);
        }

        $valeurs = $serie->serieCalendaire($fenetre);

        return array_sum($valeurs) / $fenetre;
    }

    private function vitessePonderee(DailySalesSeries $serie, int $historiqueJours, bool $exclureJoursSansVente): float
    {
        $n = min($historiqueJours, self::FENETRE_MAX_JOURS);
        $valeurs = $serie->serieCalendaire($n); // oldest-first, last element = today
        $dernierIndex = count($valeurs) - 1;

        $numerateur = 0.0;
        $denominateur = 0.0;

        foreach ($valeurs as $i => $quantite) {
            if ($exclureJoursSansVente && $quantite <= 0.0) {
                continue;
            }

            $joursEcoules = $dernierIndex - $i;
            $poids = self::DECAY ** $joursEcoules;

            $numerateur += $poids * $quantite;
            $denominateur += $poids;
        }

        if ($denominateur <= 0.0) {
            return 0.0;
        }

        return $numerateur / $denominateur;
    }

    private function expliquer(
        bool $degrade,
        int $historiqueJours,
        ?float $perDay7,
        ?float $perDay30,
        ?float $perDay90,
        float $vitesseRetenue,
        bool $exclureJoursSansVente,
    ): string {
        $vitesseTxt = number_format($vitesseRetenue, 2);

        if ($degrade) {
            $note = $exclureJoursSansVente
                ? ' Les jours sans vente ont été exclus du calcul pour éviter de fausser la moyenne sur un échantillon aussi réduit.'
                : '';

            return "Historique limité à {$historiqueJours} jour(s) (moins de 30 jours). La vitesse de vente ".
                "retenue de {$vitesseTxt} unités/jour est provisoire et pourrait évoluer avec plus de données.{$note}";
        }

        $fenetres = [];
        if ($perDay7 !== null) {
            $fenetres[] = '7 jours : '.number_format($perDay7, 2).'/jour';
        }
        if ($perDay30 !== null) {
            $fenetres[] = '30 jours : '.number_format($perDay30, 2).'/jour';
        }
        if ($perDay90 !== null) {
            $fenetres[] = '90 jours : '.number_format($perDay90, 2).'/jour';
        }

        $detail = $fenetres === [] ? '' : ' ('.implode(', ', $fenetres).')';

        return "Sur la base de {$historiqueJours} jours d'historique, la vitesse de vente retenue (pondérée en ".
            "faveur des jours récents) est de {$vitesseTxt} unités par jour{$detail}. Historique jugé fiable.";
    }
}
