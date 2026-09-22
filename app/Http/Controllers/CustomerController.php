<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Clients" screen — /clients. No existing mock page covers this entity
 * (see docs/frontend-inventory.md — Produits/Clients were never mocked);
 * resources/js/Pages/Clients.jsx was built new, copying the card/table
 * classes of resources/js/components/logistics-dashboard/pages/
 * SuppliersPage.jsx (closest sibling: a simple card with a title + directory
 * table), plus the inline add/edit/delete form pattern from
 * resources/js/Pages/AlertsJournal.jsx.
 *
 * `Customer` uses SoftDeletes + BelongsToCompany: destroy() soft-deletes.
 * No field on this table has a unique constraint per the schema (see
 * database/migrations/2026_09_19_035300_create_customers_table.php), so no
 * uniqueness rule is invented here per CLAUDE.md.
 */
class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        $clients = Customer::where('company_id', $companyId)
            ->orderBy('nom')
            ->get();

        return Inertia::render('Clients', [
            'clients' => $clients->map(fn (Customer $c) => $this->present($c))->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());

        $donnees['company_id'] = $request->user()->company_id;

        Customer::create($donnees);

        return back()->with('success', 'Client créé.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());

        $customer->update($donnees);

        return back()->with('success', 'Client mis à jour.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $customer->delete();

        return back()->with('success', 'Client supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'ville' => ['required', 'string', 'max:255'],
            'zone' => ['required', 'string', 'max:255'],
            'adresse' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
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
            'ville.required' => 'La ville est obligatoire.',
            'zone.required' => 'La zone est obligatoire.',
            'adresse.max' => "L'adresse ne peut pas dépasser 2000 caractères.",
            'latitude.numeric' => 'La latitude doit être un nombre.',
            'latitude.between' => 'La latitude doit être comprise entre -90 et 90.',
            'longitude.numeric' => 'La longitude doit être un nombre.',
            'longitude.between' => 'La longitude doit être comprise entre -180 et 180.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'nom' => $customer->nom,
            'ville' => $customer->ville,
            'zone' => $customer->zone,
            'adresse' => $customer->adresse,
            'latitude' => $customer->latitude !== null ? (float) $customer->latitude : null,
            'longitude' => $customer->longitude !== null ? (float) $customer->longitude : null,
        ];
    }
}
