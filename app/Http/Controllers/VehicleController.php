<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Véhicules" screen — /vehicules. The closest existing mock,
 * resources/js/components/logistics-dashboard/pages/TransportPage.jsx,
 * models live fleet *tracking* (driver, route, ETA, transit/idle/maintenance
 * status) — none of which exist on the real `Vehicle` reference-data model
 * (`nom`, `capacite`, `type` only; see database/migrations/
 * 2026_09_19_035333_create_vehicles_table.php). Per CLAUDE.md's fallback
 * rule (real data that doesn't fit the existing design), resources/js/Pages/
 * Vehicules.jsx reuses TransportPage.jsx's exact card/table scaffolding
 * verbatim but with columns limited to the vehicle's actual fields, rather
 * than inventing fleet-tracking data that has no backing column.
 *
 * `Vehicle` does NOT use SoftDeletes (per the original schema spec) — this
 * is a genuine hard delete. `deliveries.vehicle_id` is declared
 * `cascadeOnDelete()` at the DB level (see database/migrations/
 * 2026_09_19_035339_create_deliveries_table.php), meaning a raw ->delete()
 * would silently cascade-erase every delivery for this vehicle instead of
 * raising a constraint violation — the opposite of the "friendly blocked
 * delete" behaviour this mission asks for. destroy() therefore explicitly
 * checks for existing deliveries() first and blocks with a French flash
 * error before ever calling delete(); the try/catch around delete() is kept
 * as defense-in-depth only, in case the FK behaviour ever changes.
 */
class VehicleController extends Controller
{
    public function index(Request $request): Response
    {
        $vehicules = Vehicle::where('company_id', $request->user()->company_id)
            ->orderBy('nom')
            ->get();

        return Inertia::render('Vehicules', [
            'vehicules' => $vehicules->map(fn (Vehicle $v) => $this->present($v))->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());

        $donnees['company_id'] = $request->user()->company_id;

        Vehicle::create($donnees);

        return back()->with('success', 'Véhicule créé.');
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());

        $vehicle->update($donnees);

        return back()->with('success', 'Véhicule mis à jour.');
    }

    public function destroy(Request $request, Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->deliveries()->exists()) {
            return back()->with('error', 'Impossible de supprimer ce véhicule : il est utilisé dans des livraisons existantes.');
        }

        try {
            $vehicle->delete();
        } catch (QueryException) {
            return back()->with('error', 'Impossible de supprimer ce véhicule : il est utilisé dans des livraisons existantes.');
        }

        return back()->with('success', 'Véhicule supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'capacite' => ['required', 'numeric', 'min:0'],
            'type' => ['required', 'string', 'max:255'],
            'cout_par_km_dh' => ['nullable', 'numeric', 'min:0'],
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
            'capacite.required' => 'La capacité est obligatoire.',
            'capacite.numeric' => 'La capacité doit être un nombre.',
            'capacite.min' => 'La capacité doit être positive.',
            'type.required' => 'Le type est obligatoire.',
            'cout_par_km_dh.numeric' => 'Le coût par kilomètre doit être un nombre.',
            'cout_par_km_dh.min' => 'Le coût par kilomètre doit être positif.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'nom' => $vehicle->nom,
            'capacite' => (float) $vehicle->capacite,
            'type' => $vehicle->type,
            'coutParKmDh' => $vehicle->cout_par_km_dh !== null ? (float) $vehicle->cout_par_km_dh : null,
        ];
    }
}
