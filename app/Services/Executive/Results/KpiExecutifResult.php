<?php

namespace App\Services\Executive\Results;

/**
 * One Agent Exécutif KPI: a stable machine key (`cle`), a French display
 * label, and its period-over-period comparison. Presentation concerns
 * (icon, color, number formatting for the frozen KpiCard/RevenueKpiCard
 * design) live in App\Services\Executive\ExecutiveSummaryPresenter, not
 * here — this is the plain computed fact.
 */
final readonly class KpiExecutifResult
{
    public function __construct(
        public string $cle,
        public string $label,
        public ComparaisonPeriodeResult $comparaison,
    ) {}
}
