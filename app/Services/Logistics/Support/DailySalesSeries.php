<?php

namespace App\Services\Logistics\Support;

use DateTimeImmutable;

/**
 * Turns a raw array of daily sales facts into a clean day => quantity map,
 * plus the handful of helpers (earliest date, calendar-day span, trailing
 * windows) that both SalesVelocityCalculator and ReorderPointCalculator
 * need, so "what counts as a calendar day of history" lives in exactly one
 * place instead of being duplicated across calculators.
 *
 * Input shape:
 *
 * array<array{date: DateTimeImmutable, quantite: float}>
 *
 * Multiple entries for the same calendar date are summed together
 * automatically. Facts dated after the reference date are ignored
 * defensively (they cannot represent real observed history).
 */
final class DailySalesSeries
{
    /** @var array<string, float> Y-m-d => summed quantite for that day */
    private array $parJour = [];

    private ?DateTimeImmutable $premiereDate = null;

    private readonly DateTimeImmutable $referenceDate;

    /**
     * @param array<array{date: DateTimeImmutable, quantite: float}> $faits
     */
    public function __construct(array $faits, DateTimeImmutable $referenceDate)
    {
        $this->referenceDate = $referenceDate->setTime(0, 0, 0);

        foreach ($faits as $fait) {
            $date = $fait['date']->setTime(0, 0, 0);

            if ($date > $this->referenceDate) {
                continue;
            }

            $key = $date->format('Y-m-d');
            $this->parJour[$key] = ($this->parJour[$key] ?? 0.0) + (float) $fait['quantite'];

            if ($this->premiereDate === null || $date < $this->premiereDate) {
                $this->premiereDate = $date;
            }
        }
    }

    public function estVide(): bool
    {
        return $this->premiereDate === null;
    }

    /**
     * Number of calendar days between the earliest recorded fact and the
     * reference date, inclusive of both ends. This is "how much history do
     * we actually have", independent of how many rows were supplied (a
     * product with sales on only 2 of the last 40 days still has 40 days of
     * *history*, even though only 2 days have recorded activity).
     */
    public function historiqueEnJours(): int
    {
        if ($this->premiereDate === null) {
            return 0;
        }

        return (int) $this->premiereDate->diff($this->referenceDate)->days + 1;
    }

    public function quantitePour(DateTimeImmutable $jour): float
    {
        return $this->parJour[$jour->setTime(0, 0, 0)->format('Y-m-d')] ?? 0.0;
    }

    /**
     * @return array<int, float> Quantités pour chacun des $nombreDeJours
     *                           jours calendaires se terminant à la date de
     *                           référence (le premier élément est le plus
     *                           ancien), jours sans vente inclus (valeur 0.0).
     */
    public function serieCalendaire(int $nombreDeJours): array
    {
        $serie = [];

        for ($i = $nombreDeJours - 1; $i >= 0; $i--) {
            $jour = $this->referenceDate->modify("-{$i} days");
            $serie[] = $this->quantitePour($jour);
        }

        return $serie;
    }

    /**
     * Same as serieCalendaire() but only the days that actually had
     * recorded activity (quantite > 0) are kept — used in "degraded mode"
     * when zero-activity days are excluded from an average's denominator.
     *
     * @return array<int, float>
     */
    public function serieJoursActifs(int $nombreDeJours): array
    {
        return array_values(array_filter(
            $this->serieCalendaire($nombreDeJours),
            static fn (float $q): bool => $q > 0.0,
        ));
    }
}
