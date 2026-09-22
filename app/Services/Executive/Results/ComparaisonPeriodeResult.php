<?php

namespace App\Services\Executive\Results;

/**
 * Period-over-period comparison for a single KPI value.
 *
 * `sens` is one of 'hausse' | 'baisse' | 'stable' | 'indisponible'. The first
 * three match the contract requested for Agent Exécutif's KPI comparisons;
 * 'indisponible' is a deliberate, documented extension for KPIs where no
 * genuine historical baseline exists to compare against (see
 * ExecutiveSummaryService::tauxRuptureEtSurstock() — `stock_classifications`
 * is an upsert-latest table, per its own docblock, so "the rupture rate 30
 * days ago" is simply not a fact this schema retains). Reporting 'stable' in
 * that case would be a fabrication (it implies "we checked, and it didn't
 * move"), so a fourth, explicit value is used instead rather than forcing an
 * inaccurate fit into the requested three-value contract.
 */
final readonly class ComparaisonPeriodeResult
{
    public function __construct(
        public float $valeur,
        public ?float $valeurPrecedente,
        public ?float $variationPourcentage,
        public string $sens,
    ) {}

    /**
     * Below this absolute percentage-point variation, a KPI is considered
     * 'stable' rather than a genuine hausse/baisse — avoids labelling
     * meaningless floating-point noise (e.g. 0.02%) as a trend.
     */
    private const SEUIL_STABLE_POURCENTAGE = 1.0;

    public static function comparer(float $valeur, ?float $valeurPrecedente): self
    {
        if ($valeurPrecedente === null) {
            return new self($valeur, null, null, 'indisponible');
        }

        if ($valeurPrecedente === 0.0) {
            $variation = $valeur === 0.0 ? 0.0 : 100.0;
        } else {
            $variation = (($valeur - $valeurPrecedente) / abs($valeurPrecedente)) * 100.0;
        }

        $sens = match (true) {
            abs($variation) < self::SEUIL_STABLE_POURCENTAGE => 'stable',
            $variation > 0.0 => 'hausse',
            default => 'baisse',
        };

        return new self($valeur, $valeurPrecedente, $variation, $sens);
    }
}
