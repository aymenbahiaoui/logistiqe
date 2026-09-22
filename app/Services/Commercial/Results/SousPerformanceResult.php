<?php

namespace App\Services\Commercial\Results;

use App\Enums\SituationSousPerformance;
use App\Services\Forecasting\Results\UnderperformanceResult;
use App\Services\Logistics\Confidence;

/**
 * Output of App\Services\Commercial\SousPerformanceAnalyzer::analyser() — the
 * three-reference sous-performance verdict for one scope (produit/gamme/
 * marque/global) over one period.
 *
 * `tauxAtteinteObjectifPourcentage` / `ecartObjectifQuantite` /
 * `ecartObjectifMontantDh` are null when no objectif is configured for this
 * scope+période (App\Models\SalesTarget) — never an error, per the spec's
 * explicit "sans objectif défini... retombe sur l'historique sans jamais
 * échouer". `ecartVsPrevisionPourcentage` is likewise null when no evaluated
 * App\Models\ForecastSnapshot exists yet for this scope.
 */
final readonly class SousPerformanceResult
{
    public function __construct(
        public SituationSousPerformance $situation,
        public ?float $tauxAtteinteObjectifPourcentage,
        public ?float $ecartObjectifQuantite,
        public ?float $ecartObjectifMontantDh,
        public UnderperformanceResult $historique,
        public ?float $ecartVsPrevisionPourcentage,
        public Confidence $confiance,
        public string $explication,
    ) {}
}
