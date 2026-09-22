<?php

namespace App\Http\Controllers;

use App\Enums\StorageZoneType;
use App\Models\StorageZone;
use App\Services\Entrepot\PickingStatsService;
use App\Services\Entrepot\ReimplantationRecommender;
use App\Services\Entrepot\Results\PickingStatsResult;
use App\Services\Entrepot\Results\ReimplantationRecommendation;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Zones de stockage" screen — /zones-stockage. The closest existing mock,
 * resources/js/components/logistics-dashboard/pages/WarehousesPage.jsx,
 * models a full warehouse (location, utilization %, staff headcount,
 * active/maintenance status) — none of which exist on the real
 * `StorageZone` reference-data model (`nom`, `type`, `priorite` only; see
 * database/migrations/2026_09_19_035236_create_storage_zones_table.php).
 * Per CLAUDE.md's fallback rule, resources/js/Pages/ZonesStockage.jsx reuses
 * WarehousesPage.jsx's exact card-grid scaffolding verbatim but with fields
 * limited to the zone's actual columns.
 *
 * `StorageZone` does NOT use SoftDeletes (per the original schema spec) —
 * this is a genuine hard delete. Both `stock_items.storage_zone_id` and
 * `deliveries.storage_zone_id` reference this table at the DB level with
 * cascadeOnDelete()/nullOnDelete() respectively (see database/migrations/
 * 2026_09_19_035244_create_stock_items_table.php and .../035339_create_
 * deliveries_table.php) — so a raw ->delete() would silently cascade-erase
 * stock rows rather than raise a constraint violation. destroy() therefore
 * explicitly checks for existing stockItems() first and blocks with a
 * French flash error before calling delete(); the try/catch is
 * defense-in-depth only.
 *
 * Also serves Agent Entrepôt's re-slotting recommendations
 * (`recommandationsReimplantation`, App\Services\Entrepot\
 * ReimplantationRecommender) on this SAME page/route rather than a separate
 * one: it's a "what should move where" view about these same zones, not a
 * duplicate of the zones CRUD grid above it — see
 * resources/js/Pages/ZonesStockage.jsx for where it renders.
 */
class StorageZoneController extends Controller
{
    public function __construct(
        private readonly ReimplantationRecommender $recommender,
        private readonly PickingStatsService $pickingStats,
    ) {}

    public function index(Request $request): Response
    {
        $zones = StorageZone::where('company_id', $request->user()->company_id)
            ->orderBy('priorite')
            ->orderBy('nom')
            ->get();

        $company = $request->user()->company;

        return Inertia::render('ZonesStockage', [
            'zones' => $zones->map(fn (StorageZone $z) => $this->present($z))->values()->all(),
            'typeOptions' => $this->typeOptions(),
            // Deferred: computing this scans the whole active-product
            // portfolio (RotationCalculator's ABC classification is
            // inherently whole-portfolio) — same Inertia::defer() +
            // skeleton-fallback convention already used by
            // DashboardController/ForecastController/AnalyticsController
            // (see resources/js/Pages/Forecast.jsx for the frontend half).
            'recommandationsReimplantation' => Inertia::defer(
                fn () => $this->presentRecommandations($this->recommender->recommander($company))
            ),
            // Deferred for the same reason as above: it scans every
            // completed PickingSession in the rolling window (see
            // App\Services\Entrepot\PickingStatsService).
            'kpiEntrepot' => Inertia::defer(
                fn () => $this->presentKpiEntrepot($this->pickingStats->resume($company))
            ),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());

        $donnees['company_id'] = $request->user()->company_id;
        $donnees['priorite'] = $donnees['priorite'] ?? 0;

        StorageZone::create($donnees);

        return back()->with('success', 'Zone de stockage créée.');
    }

    public function update(Request $request, StorageZone $storageZone): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());

        $donnees['priorite'] = $donnees['priorite'] ?? 0;

        $storageZone->update($donnees);

        return back()->with('success', 'Zone de stockage mise à jour.');
    }

    public function destroy(Request $request, StorageZone $storageZone): RedirectResponse
    {
        if ($storageZone->stockItems()->exists()) {
            return back()->with('error', 'Impossible de supprimer cette zone : elle contient du stock existant.');
        }

        try {
            $storageZone->delete();
        } catch (QueryException) {
            return back()->with('error', 'Impossible de supprimer cette zone : elle contient du stock existant.');
        }

        return back()->with('success', 'Zone de stockage supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(array_map(fn (StorageZoneType $t) => $t->value, StorageZoneType::cases()))],
            'priorite' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'type.required' => 'Le type est obligatoire.',
            'type.in' => 'Le type sélectionné est invalide.',
            'priorite.integer' => 'La priorité doit être un nombre entier.',
            'priorite.min' => 'La priorité doit être positive.',
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function typeOptions(): array
    {
        $labels = [
            StorageZoneType::Reception->value => 'Réception',
            StorageZoneType::Picking->value => 'Picking',
            StorageZoneType::Reserve->value => 'Réserve',
            StorageZoneType::Expedition->value => 'Expédition',
        ];

        return collect(StorageZoneType::cases())
            ->map(fn (StorageZoneType $t) => ['value' => $t->value, 'label' => $labels[$t->value]])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(StorageZone $zone): array
    {
        $labels = [
            StorageZoneType::Reception->value => 'Réception',
            StorageZoneType::Picking->value => 'Picking',
            StorageZoneType::Reserve->value => 'Réserve',
            StorageZoneType::Expedition->value => 'Expédition',
        ];

        return [
            'id' => $zone->id,
            'nom' => $zone->nom,
            'type' => $zone->type->value,
            'typeLabel' => $labels[$zone->type->value] ?? $zone->type->value,
            'priorite' => $zone->priorite,
        ];
    }

    /**
     * @param  ReimplantationRecommendation[]  $recommandations
     * @return array<int, array<string, mixed>>
     */
    private function presentRecommandations(array $recommandations): array
    {
        return array_map(static fn (ReimplantationRecommendation $r): array => [
            'productId' => $r->productId,
            'productReference' => $r->productReference,
            'productDesignation' => $r->productDesignation,
            'type' => $r->type,
            'zoneActuelleNom' => $r->zoneActuelleNom,
            'zoneRecommandeeNom' => $r->zoneRecommandeeNom,
            'explication' => $r->explication,
        ], $recommandations);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentKpiEntrepot(PickingStatsResult $stats): array
    {
        return [
            'nombreSessions' => $stats->nombreSessions,
            'tempsMoyenParLigneSecondes' => $stats->tempsMoyenParLigneSecondes,
            'tempsMoyenParUniteSecondes' => $stats->tempsMoyenParUniteSecondes,
            'tempsMoyenParCommandeSecondes' => $stats->tempsMoyenParCommandeSecondes,
            'parPreparateur' => $stats->parPreparateur,
            'parZone' => $stats->parZone,
            'zoneLaPlusLenteNom' => $stats->zoneLaPlusLenteNom,
            'zoneLaPlusLenteTempsParLigneSecondes' => $stats->zoneLaPlusLenteTempsParLigneSecondes,
        ];
    }
}
