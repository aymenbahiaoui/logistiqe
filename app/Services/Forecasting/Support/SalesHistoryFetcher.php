<?php

namespace App\Services\Forecasting\Support;

use App\Models\Company;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

/**
 * Pulls a product's daily sales facts for App\Services\Forecasting\
 * DemandForecaster / App\Services\Logistics\SalesVelocityCalculator, as a
 * window STRICTLY bounded on both ends: [dateReference - joursHistorique,
 * dateReference).
 *
 * Extracted from what used to be RunForecastCommand::historiqueVentes()
 * (which only bounded the start of the window, relying on the fact that
 * $dateReference was always "now" — no future Sale rows could exist to leak
 * in). That assumption breaks the moment a caller passes a PAST
 * $dateReference, which is exactly what BacktestForecastCommand needs to do:
 * replay DemandForecaster as of a past cutoff using ONLY sales that existed
 * before that cutoff. Bounding both ends here, once, means neither caller
 * can reintroduce that lookahead leak by accident.
 */
final class SalesHistoryFetcher {
    private const HISTORIQUE_JOURS_DEFAUT = 800;

    /**
     * @return array<array{date: DateTimeImmutable, quantite: float}>
     */
    public function pour(
        Company $company,
        int $productId,
        CarbonImmutable $dateReference,
        int $joursHistorique = self::HISTORIQUE_JOURS_DEFAUT,
    ): array {
        $depuis = $dateReference->subDays($joursHistorique)->toDateString();
        $jusqua = $dateReference->toDateString();

        return Sale::where('company_id', $company->id)
            ->where('product_id', $productId)
            ->where('date_vente', '>=', $depuis)
            ->where('date_vente', '<', $jusqua)
            ->select('date_vente', 'quantite')
            ->get()
            ->map(static fn (Sale $vente): array => [
                'date' => new DateTimeImmutable($vente->date_vente->format('Y-m-d')),
                'quantite' => (float) $vente->quantite,
            ])
            ->all();
    }
}
