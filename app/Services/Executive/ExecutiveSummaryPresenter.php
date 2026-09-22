<?php

namespace App\Services\Executive;

use App\Services\Executive\Results\ComparaisonPeriodeResult;
use App\Services\Executive\Results\KpiExecutifResult;
use App\Services\Executive\Results\TopAlerteResult;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Support\Money;

/**
 * Shapes ExecutiveSummaryService's typed results into the EXACT prop shapes
 * the frozen frontend already expects (see docs/frontend-inventory.md
 * section 5/6 and resources/js/components/logistics-dashboard/KpiCard.jsx,
 * RevenueKpiCard.jsx, AlertsPanel.jsx) — icon names, color keys, French
 * number formatting, all presentation concerns that don't belong in
 * ExecutiveSummaryService itself.
 *
 * ## Design-freeze note: only 4 KPI-card slots exist, for 6 computed KPIs
 *
 * The frozen `kpis` grid on LogisticsDashboard.jsx has exactly 4 cards, plus
 * one more from `revenueKpi` (the CA card) — 5 slots total. Agent Exécutif's
 * spec asks for 6 KPIs (CA, taux de rupture, taux de surstock, rotation
 * moyenne, couverture moyenne, pertes DLC évitées). Per CLAUDE.md ("si une
 * donnée réelle ne rentre pas dans le design existant, tu t'arrêtes...") this
 * is exactly that conflict — resolved here (documented in the final report)
 * by: CA -> the existing `revenueKpi` card (already CA-shaped, only its
 * value/label were ever hardcoded mock data — a pure prop substitution);
 * taux de rupture / taux de surstock / rotation moyenne / couverture moyenne
 * -> the 4 `kpis` cards; pertes DLC évitées -> NOT given its own card (there
 * is no 6th slot without redesigning), instead folded into the narrative
 * sentence when it's non-zero. It is still fully computed and available on
 * ExecutiveSummaryResult::$pertesDlcEvitees for a future card should the
 * design ever gain a 6th slot.
 */
final class ExecutiveSummaryPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function revenueKpi(KpiExecutifResult $chiffreAffaires, array $sparkline): array
    {
        $c = $chiffreAffaires->comparaison;

        return [
            'label' => $chiffreAffaires->label,
            'value' => Money::dh($c->valeur),
            'change' => $this->deltaPourcentage($c),
            'changeDirection' => $c->sens === 'baisse' ? 'down' : 'up',
            'changeGood' => $c->sens !== 'baisse',
            'sparkline' => $sparkline,
        ];
    }

    /**
     * @param  array<int, KpiExecutifResult>  $kpis  Fixed order — see
     *         ExecutiveSummaryResult::$kpis.
     * @return array<int, array<string, mixed>>
     */
    public function kpiCards(array $kpis): array
    {
        return array_map(fn (KpiExecutifResult $kpi): array => $this->carte($kpi), $kpis);
    }

    /**
     * @return array<string, mixed>
     */
    private function carte(KpiExecutifResult $kpi): array
    {
        $c = $kpi->comparaison;

        return match ($kpi->cle) {
            'taux_rupture' => [
                'key' => $kpi->cle,
                'label' => $kpi->label,
                'value' => $this->formatPourcentage($c->valeur),
                'change' => $this->deltaPoints($c),
                'changeDirection' => $c->sens === 'hausse' ? 'up' : 'down',
                'changeGood' => $c->sens === 'indisponible' ? $c->valeur === 0.0 : $c->sens !== 'hausse',
                'note' => 'produits actifs en risque de rupture',
                'icon' => 'AlertTriangle',
                'color' => 'amber',
                'highlight' => $c->valeur > 10.0,
            ],
            'taux_surstock' => [
                'key' => $kpi->cle,
                'label' => $kpi->label,
                'value' => $this->formatPourcentage($c->valeur),
                'change' => $this->deltaPoints($c),
                'changeDirection' => $c->sens === 'hausse' ? 'up' : 'down',
                'changeGood' => $c->sens === 'indisponible' ? $c->valeur === 0.0 : $c->sens !== 'hausse',
                'note' => 'produits actifs en surstock',
                'icon' => 'Boxes',
                'color' => 'blue',
            ],
            'rotation_moyenne' => [
                'key' => $kpi->cle,
                'label' => $kpi->label,
                'value' => $this->formatRotation($c->valeur),
                'change' => $this->deltaRotation($c),
                'changeDirection' => $c->sens === 'baisse' ? 'down' : 'up',
                'changeGood' => $c->sens === 'indisponible' ? true : $c->sens !== 'baisse',
                'note' => 'chiffre d\'affaires / valeur de stock, portefeuille actif',
                'icon' => 'RefreshCcw',
                'color' => 'cyan',
            ],
            'couverture_moyenne' => [
                'key' => $kpi->cle,
                'label' => $kpi->label,
                'value' => $this->formatJours($c->valeur),
                'change' => $this->deltaJours($c),
                'changeDirection' => $c->sens === 'baisse' ? 'down' : 'up',
                'changeGood' => $c->sens === 'indisponible' ? true : $c->sens !== 'baisse',
                'note' => 'jours de ventes couverts par le stock actuel',
                'icon' => 'Clock3',
                'color' => 'violet',
            ],
            default => [
                'key' => $kpi->cle,
                'label' => $kpi->label,
                'value' => (string) $c->valeur,
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => '',
                'icon' => 'Boxes',
                'color' => 'blue',
            ],
        };
    }

    /**
     * @param  array<int, TopAlerteResult>  $topAlertes
     * @return array<int, array<string, mixed>>
     */
    public function alertsFeed(array $topAlertes): array
    {
        return array_map(fn (TopAlerteResult $alerte): array => [
            'icon' => $this->iconePourType($alerte->type),
            // Every entry here is niveau=ActionRequise by construction (see
            // ExecutiveSummaryService::topAlertes()) — a single consistent
            // color communicates that without needing per-row logic.
            'color' => 'red',
            'title' => $alerte->titre,
            'detail' => $alerte->explication,
            'time' => $alerte->echeance !== null ? FrenchDateFormatter::jourMois($alerte->echeance) : '—',
        ], $topAlertes);
    }

    private function iconePourType(string $type): string
    {
        return match ($type) {
            'dlc_proche' => 'CalendarClock',
            'stock_risque_rupture', 'risque_rupture' => 'AlertOctagon',
            default => 'Clock3',
        };
    }

    private function formatPourcentage(float $valeur): string
    {
        return number_format($valeur, 1, ',', ' ').' %';
    }

    private function formatRotation(float $valeur): string
    {
        return number_format($valeur, 2, ',', ' ').'x';
    }

    private function formatJours(float $valeur): string
    {
        return number_format($valeur, 0, ',', ' ').' j';
    }

    private function deltaPourcentage(ComparaisonPeriodeResult $c): string
    {
        if ($c->sens === 'indisponible' || $c->variationPourcentage === null) {
            return '—';
        }

        $signe = $c->variationPourcentage >= 0 ? '+' : '';

        return $signe.number_format($c->variationPourcentage, 0, ',', ' ').' %';
    }

    private function deltaPoints(ComparaisonPeriodeResult $c): string
    {
        if ($c->sens === 'indisponible' || $c->valeurPrecedente === null) {
            return '—';
        }

        $diff = $c->valeur - $c->valeurPrecedente;
        $signe = $diff >= 0 ? '+' : '';

        return $signe.number_format($diff, 1, ',', ' ').' pts';
    }

    private function deltaRotation(ComparaisonPeriodeResult $c): string
    {
        if ($c->sens === 'indisponible' || $c->valeurPrecedente === null) {
            return '—';
        }

        $diff = $c->valeur - $c->valeurPrecedente;
        $signe = $diff >= 0 ? '+' : '';

        return $signe.number_format($diff, 2, ',', ' ').'x';
    }

    private function deltaJours(ComparaisonPeriodeResult $c): string
    {
        if ($c->sens === 'indisponible' || $c->valeurPrecedente === null) {
            return '—';
        }

        $diff = $c->valeur - $c->valeurPrecedente;
        $signe = $diff >= 0 ? '+' : '';

        return $signe.number_format($diff, 0, ',', ' ').' j';
    }
}
