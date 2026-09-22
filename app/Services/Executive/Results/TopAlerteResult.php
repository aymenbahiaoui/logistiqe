<?php

namespace App\Services\Executive\Results;

use Carbon\CarbonInterface;

/**
 * One entry of Agent Exécutif's "top alertes Action requise" list — already
 * carries everything the frozen AlertsPanel design needs (see
 * ExecutiveSummaryPresenter::alertsFeed()), sourced from an existing `Alert`
 * row rather than recomputed (see ExecutiveSummaryService::topAlertes()).
 */
final readonly class TopAlerteResult
{
    public function __construct(
        public int $id,
        public string $type,
        public string $titre,
        public string $explication,
        public ?string $actionRecommandee,
        public ?CarbonInterface $echeance,
        public float $impactFinancierEstime,
    ) {}
}
