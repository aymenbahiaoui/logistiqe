<?php

namespace App\Services\Forecasting;

use App\Services\Forecasting\Results\UnderperformanceResult;
use App\Services\Forecasting\Support\FrenchNumberWords;
use App\Services\Logistics\Confidence;

/**
 * Detects a significant AND durable sales decline in a weekly-aggregated
 * sales series (per product, per gamme, or per marque — the caller decides
 * what the series represents and supplies the matching $libelle for the
 * message).
 *
 * ## Method (comparison against a trailing baseline window)
 *
 * Given weekly totals oldest-first and the company's two thresholds (see
 * CompanySettings::seuil_baisse_significative_pourcentage = S%,
 * CompanySettings::seuil_baisse_duree_semaines = D weeks):
 *
 * 1. Requires at least 2*D weeks of history (D weeks to serve as a stable
 *    baseline + D weeks to actually evaluate). Below that, returns a
 *    neutral "not enough history" result at Confidence::Faible rather than
 *    guessing from too little data.
 * 2. The baseline is the average of the D weeks immediately BEFORE the
 *    most recent D weeks — i.e. a "recent past, but not too recent"
 *    reference window, not a long-term all-time average (which could mask
 *    a real recent structural decline by averaging it away).
 * 3. Within the D most recent weeks, count how many consecutive weeks
 *    (walking backward from the most recent) are each at or below
 *    baseline * (1 - S/100).
 * 4. enDeclin = true only if EVERY one of the D recent weeks qualifies
 *    (i.e. the count reaches D) — the decline must be both significant,
 *    per-week, against the baseline, AND durable across the whole recent
 *    window. dureeSemaines is that count, so it equals D whenever
 *    enDeclin is true.
 *
 * Confidence: Elevee when there are at least 4*D weeks of history (ample
 * baseline + margin), Moyenne between 2*D and 4*D, Faible below 2*D
 * (already an early return above).
 */
final class UnderperformanceDetector
{
    public function detecter(
        string $libelle,
        array $ventesHebdomadaires,
        float $seuilBaisseSignificativePourcentage,
        int $seuilBaisseDureeSemaines,
    ): UnderperformanceResult {
        $d = max(1, $seuilBaisseDureeSemaines);
        $n = count($ventesHebdomadaires);

        if ($n < 2 * $d) {
            return new UnderperformanceResult(
                enDeclin: false,
                dureeSemaines: 0,
                baisseObserveePourcentage: 0.0,
                explication: sprintf(
                    'Historique hebdomadaire insuffisant pour évaluer une tendance de fond sur %s (%d '.
                        'semaine(s) disponible(s), %d requises).',
                    $libelle,
                    $n,
                    2 * $d,
                ),
                confidence: Confidence::Faible,
            );
        }

        // Oldest-first: index n-1 is the most recent week.
        $fenetreRecente = array_slice($ventesHebdomadaires, $n - $d, $d);
        $fenetreBaseline = array_slice($ventesHebdomadaires, $n - (2 * $d), $d);

        $baseline = array_sum($fenetreBaseline) / $d;
        $seuilAbsolu = $baseline * (1 - $seuilBaisseSignificativePourcentage / 100.0);

        // Walk backward from the most recent week, counting the consecutive
        // run below the threshold — bounded to the D-week recent window
        // itself, never reaching into the baseline window.
        $duree = 0;
        $sommeBaisse = 0.0;

        for ($i = $n - 1; $i >= $n - $d; $i--) {
            if ($ventesHebdomadaires[$i] > $seuilAbsolu) {
                break;
            }

            $duree++;
            $sommeBaisse += $ventesHebdomadaires[$i];
        }

        $enDeclin = $duree >= $d;

        if (! $enDeclin) {
            return new UnderperformanceResult(
                enDeclin: false,
                dureeSemaines: 0,
                baisseObserveePourcentage: 0.0,
                explication: sprintf(
                    'Aucun déclin significatif et durable détecté sur %s : les baisses observées ne '.
                        'dépassent pas le seuil de %.0f%% sur %d semaines consécutives.',
                    $libelle,
                    $seuilBaisseSignificativePourcentage,
                    $d,
                ),
                confidence: $baseline > 0.0 ? Confidence::Moyenne : Confidence::Faible,
            );
        }

        $moyenneRecente = $sommeBaisse / $duree;
        $baisseObservee = $baseline > 0.0 ? (($baseline - $moyenneRecente) / $baseline) * 100.0 : 0.0;

        $confidence = match (true) {
            $n >= 4 * $d => Confidence::Elevee,
            default => Confidence::Moyenne,
        };

        $explication = sprintf(
            'Les ventes de %s diminuent depuis %s semaines. La baisse moyenne observée sur cette période '.
                'est de %.1f%% par rapport à la période de référence (%s unités/semaine en moyenne, contre '.
                '%s unités/semaine).',
            $libelle,
            FrenchNumberWords::semaines($duree),
            $baisseObservee,
            number_format($moyenneRecente, 2),
            number_format($baseline, 2),
        );

        return new UnderperformanceResult($enDeclin, $duree, $baisseObservee, $explication, $confidence);
    }
}
