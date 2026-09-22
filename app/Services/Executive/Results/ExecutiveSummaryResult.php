<?php

namespace App\Services\Executive\Results;

use Carbon\CarbonImmutable;

/**
 * The single, typed bundle App\Services\Executive\ExecutiveSummaryService
 * returns — everything Agent Exécutif's "page d'accueil du dirigeant" needs,
 * assembled once (and cached as one unit — see the service's docblock).
 *
 * @param array<int, KpiExecutifResult> $kpis Fixed order: taux_rupture,
 *        taux_surstock, rotation_moyenne, couverture_moyenne — i.e. exactly
 *        the 4 cards the frozen KpiCard grid on LogisticsDashboard.jsx has
 *        room for (see ExecutiveSummaryPresenter for why "chiffre_affaires"
 *        and "pertes DLC évitées" are NOT in this array).
 * @param array<int, TopAlerteResult> $topAlertes
 */
final readonly class ExecutiveSummaryResult
{
    public function __construct(
        public KpiExecutifResult $chiffreAffaires,
        public array $kpis,
        public PertesDlcEviteesResult $pertesDlcEvitees,
        public array $topAlertes,
        public string $narrative,
        public CarbonImmutable $periodeDebut,
        public CarbonImmutable $periodeFin,
    ) {}
}
