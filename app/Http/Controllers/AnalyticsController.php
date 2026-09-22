<?php

namespace App\Http\Controllers;

use App\Enums\DynamiqueZone;
use App\Services\Geographie\GeographieAnalysisService;
use App\Services\Geographie\Results\ZoneAnalysisResult;
use App\Services\Geographie\Results\ZoneResult;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Analyses" screen — /analyses. Wires the existing mock
 * resources/js/components/logistics-dashboard/pages/AnalyticsPage.jsx (see
 * docs/frontend-inventory.md) into a real Inertia page
 * (resources/js/Pages/Analyses.jsx).
 *
 * Prompt 21 (business plan §11) replaces ALL THREE previously-mocked/partial
 * props with App\Services\Geographie\GeographieAnalysisService's real
 * output — no data on this page is fictional anymore:
 *  - `analyticsStats`: 4 geography-specific KPI cards (zones actives, zone
 *    principale, concentration, clients perdus), REPLACING the earlier
 *    rupture/surstock/rotation/couverture bundle (still shown on
 *    /dashboard, where it originates) — the mission's own explicit prop
 *    list for this page, same `kpis` card shape.
 *  - `categoryPerformance`: the top 5 zones by chiffre d'affaires.
 *  - `analyticsInsights`: up to 3 cards, the most severe constats across
 *    dépendance/recul/croissance/sous-exploitation/attrition, using ONLY
 *    icon/color values already present in resources/js/Pages/Analyses.jsx's
 *    own lookup tables (verified against that file before writing this —
 *    `TrendingUp`/`AlertTriangle`/`Sparkles`, `emerald`/`amber`/`blue`).
 *
 * No period selector exists on this page (confirmed against Analyses.jsx
 * before writing this), so GeographieAnalysisService's fixed 90-day default
 * applies — no query param, no new UI.
 */
class AnalyticsController extends Controller
{
    public function __construct(
        private readonly GeographieAnalysisService $geographieAnalysisService,
    ) {}

    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        return Inertia::render('Analyses', [
            'analyticsStats' => Inertia::defer(function () use ($companyId) {
                $analyse = $this->geographieAnalysisService->analyser($companyId);

                return $this->buildStats($analyse);
            }),
            'categoryPerformance' => Inertia::defer(function () use ($companyId) {
                $analyse = $this->geographieAnalysisService->analyser($companyId);

                return $this->buildCategoryPerformance($analyse);
            }),
            'analyticsInsights' => Inertia::defer(function () use ($companyId) {
                $analyse = $this->geographieAnalysisService->analyser($companyId);

                return $this->buildInsights($analyse);
            }),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildStats(ZoneAnalysisResult $analyse): array
    {
        $zonesActives = count($analyse->zones);
        $principale = $analyse->zonePrincipale;
        $clientsPerdus = array_sum(array_map(
            fn (ZoneResult $z): int => count($z->attrition->clients),
            $analyse->zones,
        ));

        $top3Part = array_sum(array_map(
            fn (ZoneResult $z): float => $z->partDuCaPourcentage,
            array_slice($analyse->zones, 0, 3),
        ));

        return [
            [
                'key' => 'zones_actives',
                'label' => 'Zones actives',
                'value' => (string) $zonesActives,
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'Zones ayant généré du chiffre d\'affaires sur la période.',
                'icon' => 'Warehouse',
                'color' => 'blue',
            ],
            [
                'key' => 'zone_principale',
                'label' => 'Zone principale',
                'value' => $principale !== null ? $principale->zone : 'N/A',
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => $principale !== null
                    ? sprintf('%.0f%% du chiffre d\'affaires total.', $principale->partDuCaPourcentage)
                    : 'Aucune vente sur la période.',
                'icon' => 'Users',
                'color' => 'violet',
            ],
            [
                'key' => 'concentration',
                'label' => 'Concentration',
                'value' => sprintf('%.0f%%', $top3Part),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => $analyse->zoneEnDependance === null,
                'note' => 'Part des 3 premières zones dans le chiffre d\'affaires.',
                'icon' => 'RefreshCcw',
                'color' => 'cyan',
                'highlight' => $analyse->zoneEnDependance !== null,
            ],
            [
                'key' => 'clients_perdus',
                'label' => 'Clients perdus',
                'value' => (string) $clientsPerdus,
                'change' => '—',
                'changeDirection' => $clientsPerdus > 0 ? 'up' : 'down',
                'changeGood' => $clientsPerdus === 0,
                'note' => 'Clients réguliers inactifs, toutes zones confondues.',
                'icon' => 'AlertTriangle',
                'color' => 'amber',
                'highlight' => $clientsPerdus > 0,
            ],
        ];
    }

    /**
     * @return array<int, array{label: string, value: float, revenue: string}>
     */
    private function buildCategoryPerformance(ZoneAnalysisResult $analyse): array
    {
        return array_map(fn (ZoneResult $z): array => [
            'label' => $z->zone,
            'value' => round($z->partDuCaPourcentage),
            'revenue' => Money::dhAbrege($z->caActuel),
        ], array_slice($analyse->zones, 0, 5));
    }

    /**
     * Up to 3 cards, in the priority order the mission specifies: risque de
     * dépendance, zone en recul, zone en forte croissance, zone
     * sous-exploitée, attrition concentrée. Each check is independent and
     * may reference the same zone as another (a zone can legitimately BE
     * both the dependency risk and the one in decline) — that overlap is
     * informative, not a bug.
     *
     * @return array<int, array{icon: string, color: string, title: string, subtitle: string}>
     */
    private function buildInsights(ZoneAnalysisResult $analyse): array
    {
        $candidats = array_filter([
            $this->insightDependance($analyse),
            $this->insightRecul($analyse),
            $this->insightCroissance($analyse),
            $this->insightSousExploitee($analyse),
            $this->insightAttrition($analyse),
        ], fn (?array $c): bool => $c !== null);

        return array_slice(array_values($candidats), 0, 3);
    }

    /**
     * @return ?array{icon: string, color: string, title: string, subtitle: string}
     */
    private function insightDependance(ZoneAnalysisResult $analyse): ?array
    {
        $zone = $analyse->zoneEnDependance;

        if ($zone === null) {
            return null;
        }

        return [
            'icon' => 'AlertTriangle',
            'color' => 'amber',
            'title' => sprintf('%s : %.0f%% du chiffre d\'affaires', $zone->zone, $zone->partDuCaPourcentage),
            'subtitle' => 'Risque de dépendance à cette zone — diversifier les autres zones limiterait ce risque.',
        ];
    }

    /**
     * @return ?array{icon: string, color: string, title: string, subtitle: string}
     */
    private function insightRecul(ZoneAnalysisResult $analyse): ?array
    {
        $zone = $this->pireEntreLesZonesEnRecul($analyse);

        if ($zone === null) {
            return null;
        }

        return [
            'icon' => 'AlertTriangle',
            'color' => 'amber',
            'title' => sprintf('%s : %.0f%% sur la période', $zone->zone, $zone->variationVsPeriodePrecedentePourcentage ?? 0.0),
            'subtitle' => sprintf('Chiffre d\'affaires en recul, %d client(s) actif(s) sur la zone.', $zone->clientsActifs),
        ];
    }

    /**
     * @return ?array{icon: string, color: string, title: string, subtitle: string}
     */
    private function insightCroissance(ZoneAnalysisResult $analyse): ?array
    {
        $zone = $this->meilleureEntreLesZonesEnCroissance($analyse);

        if ($zone === null) {
            return null;
        }

        return [
            'icon' => 'TrendingUp',
            'color' => 'emerald',
            'title' => sprintf('%s : +%.0f%% sur la période', $zone->zone, $zone->variationVsPeriodePrecedentePourcentage ?? 0.0),
            'subtitle' => sprintf(
                '%d client(s) actif(s), panier moyen %s. Zone à prioriser dans les tournées.',
                $zone->clientsActifs,
                Money::dh($zone->panierMoyenDh),
            ),
        ];
    }

    /**
     * @return ?array{icon: string, color: string, title: string, subtitle: string}
     */
    private function insightSousExploitee(ZoneAnalysisResult $analyse): ?array
    {
        foreach ($analyse->zones as $zone) {
            if (! $zone->sousExploitee) {
                continue;
            }

            return [
                'icon' => 'Sparkles',
                'color' => 'blue',
                'title' => sprintf('%s : potentiel sous-exploité', $zone->zone),
                'subtitle' => sprintf(
                    '%d client(s) actif(s), panier moyen %s — en retrait par rapport à la moyenne de la société.',
                    $zone->clientsActifs,
                    Money::dh($zone->panierMoyenDh),
                ),
            ];
        }

        return null;
    }

    /**
     * @return ?array{icon: string, color: string, title: string, subtitle: string}
     */
    private function insightAttrition(ZoneAnalysisResult $analyse): ?array
    {
        foreach ($analyse->zones as $zone) {
            $estSignificative = $analyse->zonePrincipale?->zone === $zone->zone || $analyse->zoneEnDependance?->zone === $zone->zone;

            if ($zone->attrition->estVide() || ! $estSignificative) {
                continue;
            }

            return [
                'icon' => 'AlertTriangle',
                'color' => 'amber',
                'title' => sprintf('%s : %d client(s) à relancer', $zone->zone, count($zone->attrition->clients)),
                'subtitle' => sprintf('Volume estimé non renouvelé : %s.', Money::dh($zone->attrition->volumeTotalPerduEstimeDh)),
            ];
        }

        return null;
    }

    private function pireEntreLesZonesEnRecul(ZoneAnalysisResult $analyse): ?ZoneResult
    {
        $pire = null;

        foreach ($analyse->zones as $zone) {
            if ($zone->dynamique !== DynamiqueZone::Recul) {
                continue;
            }

            if ($pire === null || ($zone->variationVsPeriodePrecedentePourcentage ?? 0.0) < ($pire->variationVsPeriodePrecedentePourcentage ?? 0.0)) {
                $pire = $zone;
            }
        }

        return $pire;
    }

    private function meilleureEntreLesZonesEnCroissance(ZoneAnalysisResult $analyse): ?ZoneResult
    {
        $meilleure = null;

        foreach ($analyse->zones as $zone) {
            if ($zone->dynamique !== DynamiqueZone::Croissance) {
                continue;
            }

            if ($meilleure === null || ($zone->variationVsPeriodePrecedentePourcentage ?? 0.0) > ($meilleure->variationVsPeriodePrecedentePourcentage ?? 0.0)) {
                $meilleure = $zone;
            }
        }

        return $meilleure;
    }
}
