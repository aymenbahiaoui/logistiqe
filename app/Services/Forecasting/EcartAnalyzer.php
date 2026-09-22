<?php

namespace App\Services\Forecasting;

use App\Services\Forecasting\Results\EcartResult;
use App\Services\Forecasting\Results\FiabiliteResult;
use App\Services\Logistics\Confidence;

/**
 * For a completed period, compares the realized sales figure against what
 * had been forecast for that same period (via a previously-written
 * App\Models\ForecastSnapshot, evaluated by
 * App\Console\Commands\EvaluateForecastGapsCommand), and against the same
 * period one year prior (N-1), when either comparison point is available.
 *
 * Deliberately takes plain, already-aggregated numbers rather than a date
 * range + Eloquent queries: this class stays pure PHP and testable in
 * isolation, and it doesn't need to know *how* the caller got the figures —
 * only how to compare them.
 */
final class EcartAnalyzer
{
    /**
     * Below this many evaluated snapshots, fiabilite() always returns
     * Confidence::Faible regardless of the MAPE value itself: a MAPE
     * computed from a handful of periods is not trustworthy enough to judge
     * the engine by, whether that handful happened to look good or bad.
     */
    public const SEUIL_EVALUATIONS_MINIMUM = 5;

    /** MAPE at or under this (percent) is a genuinely accurate engine for this target. */
    private const SEUIL_MAPE_ELEVEE = 20.0;

    /** MAPE at or under this (percent) is roughly on track; above it, unreliable. */
    private const SEUIL_MAPE_MOYENNE = 50.0;

    /**
     * A comparison reference at or under this many units is treated the
     * same as an exact zero: DemandForecaster can legitimately emit a tiny
     * non-zero float (e.g. 0.0000084) for a near-dead product rather than a
     * clean 0.0, and dividing by that produces a percentage in the hundreds
     * of millions — numerically "correct" but meaningless to a TPE/PME
     * dirigeant, and large enough to overflow forecast_snapshots.
     * ecart_pourcentage's decimal(10,2) column. 0.5 unit: below half a
     * whole unit, no realistic inventory quantity makes a percentage
     * comparison informative anyway.
     */
    private const SEUIL_REFERENCE_NEGLIGEABLE = 0.5;

    public function analyser(float $realise, ?float $prevu, ?float $realiseAnneePrecedente): EcartResult
    {
        $ecartVsPrevision = $this->ecartPourcentage($realise, $prevu);
        $ecartVsAnneePrecedente = $this->ecartPourcentage($realise, $realiseAnneePrecedente);

        // Both comparison points available => Elevee; exactly one => Moyenne;
        // neither (nothing at all to compare against) => Faible.
        if ($ecartVsPrevision !== null && $ecartVsAnneePrecedente !== null) {
            $confiance = Confidence::Elevee;
        } elseif ($ecartVsPrevision !== null || $ecartVsAnneePrecedente !== null) {
            $confiance = Confidence::Moyenne;
        } else {
            $confiance = Confidence::Faible;
        }

        $explication = $this->expliquer($realise, $prevu, $ecartVsPrevision, $realiseAnneePrecedente, $ecartVsAnneePrecedente);

        return new EcartResult($ecartVsPrevision, $ecartVsAnneePrecedente, $confiance, $explication);
    }

    /**
     * Aggregate reliability of the engine over a set of already-evaluated
     * ForecastSnapshot::ecart_pourcentage values (signed, one per evaluated
     * snapshot — the caller is responsible for scoping which snapshots:
     * typically one product, last N months, see EvaluateForecastGapsCommand
     * / RunForecastCommand). Stays pure PHP: no Eloquent query happens here.
     *
     * `confiance` here is a VERDICT on the engine's actual measured accuracy
     * for whatever was scoped in (a genuinely low MAPE => Elevee, a
     * genuinely high one => Faible), not merely "how much data backs this
     * number" — see RunForecastCommand for how this feeds back into a
     * future forecast's own Confidence.
     *
     * @param  list<float>  $ecartsPourcentages
     */
    public function fiabilite(array $ecartsPourcentages): FiabiliteResult
    {
        $n = count($ecartsPourcentages);

        if ($n === 0) {
            return new FiabiliteResult(
                mape: null,
                biais: null,
                nombreEvaluations: 0,
                confiance: Confidence::Faible,
                explication: 'Aucune prévision antérieure évaluée pour le moment : la fiabilité du moteur ne '.
                    'peut pas encore être mesurée.',
            );
        }

        $mape = array_sum(array_map('abs', $ecartsPourcentages)) / $n;
        $biais = array_sum($ecartsPourcentages) / $n;

        $confiance = match (true) {
            $n < self::SEUIL_EVALUATIONS_MINIMUM => Confidence::Faible,
            $mape <= self::SEUIL_MAPE_ELEVEE => Confidence::Elevee,
            $mape <= self::SEUIL_MAPE_MOYENNE => Confidence::Moyenne,
            default => Confidence::Faible,
        };

        $tendance = match (true) {
            abs($biais) < 5.0 => 'sans tendance marquée à sur- ou sous-estimer',
            $biais > 0 => sprintf('avec une tendance à sous-estimer la demande de %.1f points en moyenne', $biais),
            default => sprintf('avec une tendance à surestimer la demande de %.1f points en moyenne', abs($biais)),
        };

        $explication = sprintf(
            'Sur %d prévision(s) évaluée(s), l\'écart moyen absolu par rapport à la réalité est de %.1f%% (MAPE), %s.',
            $n,
            $mape,
            $tendance,
        );

        return new FiabiliteResult($mape, $biais, $n, $confiance, $explication);
    }

    private function ecartPourcentage(float $realise, ?float $reference): ?float
    {
        if ($reference === null || abs($reference) < self::SEUIL_REFERENCE_NEGLIGEABLE) {
            return null;
        }

        return (($realise - $reference) / $reference) * 100.0;
    }

    private function expliquer(
        float $realise,
        ?float $prevu,
        ?float $ecartVsPrevision,
        ?float $realiseAnneePrecedente,
        ?float $ecartVsAnneePrecedente,
    ): string {
        $phrases = [sprintf('Ventes réalisées sur la période : %s unités.', number_format($realise, 2))];

        if ($ecartVsPrevision !== null) {
            $phrases[] = sprintf(
                'Écart par rapport à la prévision (%s unités) : %s%.1f%%.',
                number_format($prevu, 2),
                $ecartVsPrevision >= 0 ? '+' : '',
                $ecartVsPrevision,
            );
        } elseif ($prevu === null) {
            $phrases[] = 'Aucune prévision antérieure évaluée pour cette période : l\'écart vs prévision ne peut pas être calculé.';
        } else {
            // A prevision WAS on record, it just predicted (near) zero — a
            // real data point, not a missing one, so this gets its own
            // message rather than being folded into the "no prevision" case
            // above. Phrased around the actual value (never hardcoded to
            // "0"): DemandForecaster can legitimately emit a tiny non-zero
            // float here (see SEUIL_REFERENCE_NEGLIGEABLE).
            $phrases[] = sprintf(
                'La prévision enregistrée pour cette période était quasi nulle (%s unité(s)) : l\'écart en '.
                    'pourcentage n\'est pas calculable de façon significative, mais la prévision existe bien.',
                number_format($prevu, 3),
            );
        }

        if ($ecartVsAnneePrecedente !== null) {
            $phrases[] = sprintf(
                'Écart par rapport à la même période l\'an dernier (%s unités) : %s%.1f%%.',
                number_format($realiseAnneePrecedente, 2),
                $ecartVsAnneePrecedente >= 0 ? '+' : '',
                $ecartVsAnneePrecedente,
            );
        } else {
            $phrases[] = 'Aucune donnée disponible pour la même période l\'an dernier.';
        }

        return implode(' ', $phrases);
    }
}
