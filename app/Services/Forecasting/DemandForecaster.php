<?php

namespace App\Services\Forecasting;

use App\Services\Forecasting\Results\ForecastResult;
use App\Services\Logistics\Confidence;
use App\Services\Logistics\Support\DailySalesSeries;
use DateTimeImmutable;

/**
 * Forecasts total demand over a horizon (typically 30/60/90 days) from a
 * daily sales history. Pure PHP: no Eloquent — pass whatever plain data a
 * command/controller has assembled (same input shape as
 * App\Services\Logistics\SalesVelocityCalculator, reusing its
 * App\Services\Logistics\Support\DailySalesSeries helper for calendar-day
 * bookkeeping rather than re-implementing it).
 *
 * ## Method (base daily forecast)
 *
 * A blend of two classic, simple forecasting techniques rather than one
 * alone — each covers a weakness of the other:
 *
 * - Weighted Moving Average (WMA) over the last 7 calendar days, weights
 *   1..7 (most recent day weighted heaviest). Reacts fast to a genuine
 *   recent shift but is noisy on its own (a single unusually large/small
 *   day swings it a lot).
 * - Simple Exponential Smoothing (SES), alpha = 0.3, run over up to the
 *   last 90 calendar days. Smooths out day-to-day noise but reacts more
 *   slowly to a real trend change. alpha = 0.3 is a standard middle-ground
 *   smoothing constant (higher would track recent data more closely, lower
 *   would smooth more aggressively); chosen rather than tuned because there
 *   is no held-out validation set in this codebase to tune it against.
 *
 * baseDailyForecast = 0.5 * WMA_7 + 0.5 * SES_final — an even 50/50 blend,
 * chosen for simplicity and because there's no basis (no backtest) to
 * justify weighting one technique over the other.
 *
 * With fewer than 7 days of calendar history, WMA-7 can't be computed
 * meaningfully; baseDailyForecast falls back to the plain average of
 * whatever active (non-zero) days exist, flagged in `explication` and
 * capped at Confidence::Faible.
 *
 * ## Seasonality coefficient
 *
 * Only attempted with >= 365 days of calendar history (documented
 * threshold, per the mission). Below that, coefficientSaisonnalite = 1.0
 * (neutral — no adjustment) rather than guessing from less than a full
 * year of data.
 *
 * With >= 365 days: coefficient = (average daily quantity over the
 * horizonJours-day window that occurred exactly one year before the
 * reference date) / (average daily quantity over the trailing 365 days).
 * This says "was this calendar period historically busier or quieter than
 * a typical day this past year?". The ratio is clamped to [0.3, 3.0] to
 * avoid an extreme, sparse-data-driven multiplier dominating the forecast.
 *
 * Edge case, accepted as-is: with exactly ~365 days of history and a large
 * horizon (e.g. 90), part of the "one year before" window falls earlier
 * than the first recorded sale and reads as 0 (DailySalesSeries' documented
 * convention for a day with no recorded activity) — this mildly biases the
 * coefficient toward <1 in that narrow situation. Not worth special-casing
 * for a threshold that is itself a simplification.
 *
 * ## Confidence
 *
 * Computed the same way as SalesVelocityCalculator (Faible < 30 days,
 * Moyenne < 90 days, Elevee >= 90 days of history), but ALWAYS capped at
 * Confidence::Moyenne afterwards via Confidence::laPlusFaible(), even with
 * years of clean history: there is no ground-truth validation of the
 * seasonality coefficient (no backtesting against held-out periods), only
 * a single year-ago data point per calendar day, so this never claims the
 * highest confidence tier.
 *
 * valeur = baseDailyForecast * horizonJours * coefficientSaisonnalite.
 */
final class DemandForecaster
{
    private const ALPHA = 0.3;

    private const POIDS_WMA = 0.5;

    private const POIDS_SES = 0.5;

    private const FENETRE_WMA_JOURS = 7;

    private const FENETRE_SES_MAX_JOURS = 90;

    private const SEUIL_HISTORIQUE_SAISONNALITE_JOURS = 365;

    private const SEUIL_HISTORIQUE_COURT = 30;

    private const COEFFICIENT_MIN = 0.3;

    private const COEFFICIENT_MAX = 3.0;

    private const METHODE = 'moyenne_mobile_ponderee_lissage_exponentiel';

    /**
     * @param  array<array{date: DateTimeImmutable, quantite: float}>  $faits
     */
    public function prevoir(array $faits, int $horizonJours, ?DateTimeImmutable $dateReference = null): ForecastResult
    {
        $dateReference = ($dateReference ?? new DateTimeImmutable())->setTime(0, 0, 0);
        $serie = new DailySalesSeries($faits, $dateReference);

        if ($serie->estVide()) {
            return new ForecastResult(
                horizonJours: $horizonJours,
                valeur: 0.0,
                methode: self::METHODE,
                confiance: Confidence::Faible,
                explication: 'Ce produit est nouveau : aucun historique de ventes n\'est disponible pour le '.
                    'moment. La prévision de demande est provisoirement fixée à 0.',
                coefficientSaisonnalite: 1.0,
            );
        }

        $historiqueJours = $serie->historiqueEnJours();
        $degrade = $historiqueJours < self::FENETRE_WMA_JOURS;

        [$baseJournaliere, $wma, $ses] = $this->baseJournaliere($serie, $historiqueJours, $degrade);
        $coefficient = $this->coefficientSaisonnalite($serie, $dateReference, $horizonJours, $historiqueJours);

        $valeur = $baseJournaliere * $horizonJours * $coefficient;

        $confianceBrute = match (true) {
            $historiqueJours < self::SEUIL_HISTORIQUE_COURT => Confidence::Faible,
            $historiqueJours < self::FENETRE_SES_MAX_JOURS => Confidence::Moyenne,
            default => Confidence::Elevee,
        };
        // Never claim more than Moyenne: no backtested validation of the
        // seasonality coefficient exists (see class docblock).
        $confiance = Confidence::laPlusFaible($confianceBrute, Confidence::Moyenne);

        $explication = $this->expliquer($horizonJours, $historiqueJours, $degrade, $baseJournaliere, $wma, $ses, $coefficient, $valeur);

        return new ForecastResult($horizonJours, $valeur, self::METHODE, $confiance, $explication, $coefficient);
    }

    /**
     * @return array{0: float, 1: ?float, 2: ?float} [baseJournaliere, wma, ses] (wma/ses null in degraded mode)
     */
    private function baseJournaliere(DailySalesSeries $serie, int $historiqueJours, bool $degrade): array
    {
        if ($degrade) {
            $actifs = $serie->serieJoursActifs($historiqueJours);

            if ($actifs === []) {
                return [0.0, null, null];
            }

            return [array_sum($actifs) / count($actifs), null, null];
        }

        $fenetreWma = min(self::FENETRE_WMA_JOURS, $historiqueJours);
        $wma = $this->moyenneMobilePonderee($serie->serieCalendaire($fenetreWma));

        $fenetreSes = min(self::FENETRE_SES_MAX_JOURS, $historiqueJours);
        $ses = $this->lissageExponentiel($serie->serieCalendaire($fenetreSes));

        $base = (self::POIDS_WMA * $wma) + (self::POIDS_SES * $ses);

        return [$base, $wma, $ses];
    }

    /**
     * @param  array<int, float>  $valeurs  Oldest-first, last element = most recent day.
     */
    private function moyenneMobilePonderee(array $valeurs): float
    {
        $n = count($valeurs);

        if ($n === 0) {
            return 0.0;
        }

        $numerateur = 0.0;
        $denominateur = 0.0;

        foreach ($valeurs as $i => $quantite) {
            $poids = $i + 1; // oldest gets weight 1, most recent gets weight n
            $numerateur += $poids * $quantite;
            $denominateur += $poids;
        }

        return $numerateur / $denominateur;
    }

    /**
     * @param  array<int, float>  $valeurs  Oldest-first, last element = most recent day.
     */
    private function lissageExponentiel(array $valeurs): float
    {
        if ($valeurs === []) {
            return 0.0;
        }

        $s = $valeurs[0];

        for ($i = 1, $n = count($valeurs); $i < $n; $i++) {
            $s = (self::ALPHA * $valeurs[$i]) + ((1 - self::ALPHA) * $s);
        }

        return $s;
    }

    private function coefficientSaisonnalite(
        DailySalesSeries $serie,
        DateTimeImmutable $dateReference,
        int $horizonJours,
        int $historiqueJours,
    ): float {
        if ($historiqueJours < self::SEUIL_HISTORIQUE_SAISONNALITE_JOURS) {
            return 1.0;
        }

        $sommeAnneePrecedente = 0.0;
        for ($i = 0; $i < $horizonJours; $i++) {
            $joursAvant = self::SEUIL_HISTORIQUE_SAISONNALITE_JOURS - $i;
            $sommeAnneePrecedente += $serie->quantitePour($dateReference->modify("-{$joursAvant} days"));
        }
        $moyenneAnneePrecedente = $sommeAnneePrecedente / $horizonJours;

        $baseline = $serie->serieCalendaire(self::SEUIL_HISTORIQUE_SAISONNALITE_JOURS);
        $moyenneBaseline = array_sum($baseline) / self::SEUIL_HISTORIQUE_SAISONNALITE_JOURS;

        if ($moyenneBaseline <= 0.0) {
            return 1.0;
        }

        $coefficient = $moyenneAnneePrecedente / $moyenneBaseline;

        return max(self::COEFFICIENT_MIN, min(self::COEFFICIENT_MAX, $coefficient));
    }

    private function expliquer(
        int $horizonJours,
        int $historiqueJours,
        bool $degrade,
        float $baseJournaliere,
        ?float $wma,
        ?float $ses,
        float $coefficient,
        float $valeur,
    ): string {
        if ($degrade) {
            return sprintf(
                'Historique limité à %d jour(s) (moins de %d) : la prévision sur %d jours est calculée à '.
                    'partir de la moyenne simple des jours avec ventes, soit %s unité(s)/jour, pour une '.
                    'valeur totale provisoire de %s unités. Cette estimation est provisoire et pourrait '.
                    'évoluer avec plus de données.',
                $historiqueJours,
                self::FENETRE_WMA_JOURS,
                $horizonJours,
                number_format($baseJournaliere, 2),
                number_format($valeur, 2),
            );
        }

        $noteSaisonnalite = $historiqueJours < self::SEUIL_HISTORIQUE_SAISONNALITE_JOURS
            ? sprintf(
                'Aucun coefficient de saisonnalité n\'a pu être calculé (moins de %d jours d\'historique) : '.
                    'un coefficient neutre de 1.0 a été retenu.',
                self::SEUIL_HISTORIQUE_SAISONNALITE_JOURS,
            )
            : sprintf(
                'Un coefficient de saisonnalité de %s a été appliqué, calculé en comparant les ventes de la '.
                    'même période l\'an dernier à la moyenne journalière de l\'année écoulée.',
                number_format($coefficient, 2),
            );

        return sprintf(
            'Prévision de demande sur %d jours : la base journalière retenue de %s unités/jour combine une '.
                'moyenne mobile pondérée sur 7 jours (%s unités/jour) et un lissage exponentiel (%s unités/jour). '.
                '%s Valeur totale prévue : %s unités. Confiance plafonnée à "Moyenne" : la saisonnalité n\'est '.
                'pas validée par un historique de comparaison (backtesting).',
            $horizonJours,
            number_format($baseJournaliere, 2),
            number_format($wma ?? 0.0, 2),
            number_format($ses ?? 0.0, 2),
            $noteSaisonnalite,
            number_format($valeur, 2),
        );
    }
}
