<?php

namespace App\Http\Controllers;

use App\Enums\SalesTargetScope;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesTarget;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Objectifs" screen — /objectifs (Prompt 20 §1). No existing mock page
 * covers sales targets (see docs/frontend-inventory.md); resources/js/
 * Pages/Objectifs.jsx was built new, copying Achats.jsx's shell/KPI-grid/
 * table/inline-form structure and its `inputClass`/`primaryButtonClass`/
 * `secondaryButtonClass` classes verbatim — the same "grow a page from
 * already-established classes" precedent Achats.jsx itself documents.
 *
 * The three-reference sous-performance DETECTION and the recommended
 * action live in App\Services\Commercial\* / App\Console\Commands\
 * AnalyzeSalesUnderperformanceCommand (the nightly sweep) — this controller
 * only presents targets and their simple, current-month "taux d'atteinte"
 * for display, never re-running that full analysis on a page load.
 */
class SalesTargetController extends Controller
{
    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;
        $debutMois = CarbonImmutable::now()->startOfMonth();

        $targets = SalesTarget::where('company_id', $companyId)
            ->whereDate('periode', $debutMois->toDateString())
            ->orderBy('portee')
            ->orderBy('portee_reference')
            ->get();

        $produits = Product::where('company_id', $companyId)->where('actif', true)->orderBy('designation')->get(['id', 'designation', 'gamme', 'marque']);

        $lignes = $targets->map(fn (SalesTarget $t) => $this->present($t, $companyId, $debutMois))->values()->all();

        return Inertia::render('Objectifs', [
            'objectifsStats' => $this->buildStats($lignes),
            'objectifs' => $lignes,
            'scopes' => array_map(fn (SalesTargetScope $s) => ['value' => $s->value, 'label' => $s->label()], SalesTargetScope::cases()),
            'gammes' => $produits->pluck('gamme')->filter()->unique()->sort()->values()->all(),
            'marques' => $produits->pluck('marque')->filter()->unique()->sort()->values()->all(),
            'produits' => $produits->map(fn (Product $p) => ['id' => $p->id, 'designation' => $p->designation])->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate($this->rules(), $this->messages());
        $companyId = $request->user()->company_id;

        $porteeReference = $donnees['portee'] === SalesTargetScope::Global->value ? 'global' : $donnees['portee_reference'];
        $periode = CarbonImmutable::parse($donnees['periode'])->startOfMonth()->toDateString();

        $existant = SalesTarget::where('company_id', $companyId)
            ->where('portee', $donnees['portee'])
            ->where('portee_reference', $porteeReference)
            ->whereDate('periode', $periode)
            ->exists();

        if ($existant) {
            return back()->with('error', 'Un objectif existe déjà pour cette portée et ce mois — modifiez-le plutôt que d\'en créer un second.');
        }

        SalesTarget::create([
            'company_id' => $companyId,
            'periode' => $periode,
            'portee' => $donnees['portee'],
            'portee_reference' => $porteeReference,
            'product_id' => $donnees['portee'] === SalesTargetScope::Produit->value ? (int) $porteeReference : null,
            'quantite_cible' => $donnees['quantite_cible'] ?? null,
            'montant_cible_dh' => $donnees['montant_cible_dh'] ?? null,
            'auteur_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Objectif créé.');
    }

    public function update(Request $request, SalesTarget $salesTarget): RedirectResponse
    {
        $donnees = $request->validate([
            'quantite_cible' => ['nullable', 'numeric', 'min:0'],
            'montant_cible_dh' => ['nullable', 'numeric', 'min:0'],
        ], [
            'quantite_cible.numeric' => 'La quantité cible doit être un nombre.',
            'montant_cible_dh.numeric' => 'Le montant cible doit être un nombre.',
        ]);

        if (($donnees['quantite_cible'] ?? null) === null && ($donnees['montant_cible_dh'] ?? null) === null) {
            return back()->with('error', 'Renseignez au moins une quantité cible ou un montant cible.');
        }

        $salesTarget->update($donnees);

        return back()->with('success', 'Objectif mis à jour.');
    }

    public function destroy(SalesTarget $salesTarget): RedirectResponse
    {
        $salesTarget->delete();

        return back()->with('success', 'Objectif supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(SalesTarget $target, int $companyId, CarbonImmutable $debutMois): array
    {
        $aujourdhui = CarbonImmutable::now();

        $query = Sale::where('company_id', $companyId)
            ->whereDate('date_vente', '>=', $debutMois->toDateString())
            ->whereDate('date_vente', '<=', $aujourdhui->toDateString());

        match ($target->portee) {
            SalesTargetScope::Produit => $query->where('product_id', $target->product_id),
            SalesTargetScope::Gamme => $query->whereHas('product', fn ($q) => $q->where('gamme', $target->portee_reference)),
            SalesTargetScope::Marque => $query->whereHas('product', fn ($q) => $q->where('marque', $target->portee_reference)),
            SalesTargetScope::Global => null,
        };

        $ligne = $query->selectRaw('SUM(quantite) as qte, SUM(montant) as mnt')->first();
        $quantiteRealisee = (float) ($ligne->qte ?? 0.0);
        $montantRealise = (float) ($ligne->mnt ?? 0.0);

        $joursEcoules = max(1, $debutMois->diffInDays($aujourdhui) + 1);
        $fraction = min(1.0, $joursEcoules / $debutMois->daysInMonth);
        $montantCibleProRata = $target->montant_cible_dh !== null ? (float) $target->montant_cible_dh * $fraction : null;

        $tauxAtteinte = ($montantCibleProRata !== null && $montantCibleProRata >= 50.0)
            ? ($montantRealise / $montantCibleProRata) * 100.0
            : null;

        return [
            'id' => $target->id,
            'portee' => $target->portee->value,
            'porteeLabel' => $target->portee->label(),
            'porteeReference' => $target->portee_reference,
            'periode' => $target->periode->format('Y-m'),
            'quantiteCible' => $target->quantite_cible !== null ? (float) $target->quantite_cible : null,
            'montantCibleDh' => $target->montant_cible_dh !== null ? Money::dh((float) $target->montant_cible_dh) : null,
            'quantiteRealisee' => $quantiteRealisee,
            'montantRealiseDh' => Money::dh($montantRealise),
            'tauxAtteintePourcentage' => $tauxAtteinte !== null ? round($tauxAtteinte) : null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     * @return array<int, array<string, mixed>>
     */
    private function buildStats(array $lignes): array
    {
        $taux = array_values(array_filter(array_map(fn (array $l) => $l['tauxAtteintePourcentage'], $lignes), fn ($v) => $v !== null));
        $moyenne = $taux !== [] ? array_sum($taux) / count($taux) : null;
        $enRetard = count(array_filter($taux, fn ($t) => $t < 80));

        return [
            [
                'key' => 'objectifs_actifs',
                'label' => 'Objectifs actifs ce mois',
                'value' => (string) count($lignes),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => "Portées suivies pour le mois en cours.",
                'icon' => 'ClipboardList',
                'color' => 'blue',
            ],
            [
                'key' => 'taux_moyen',
                'label' => "Taux d'atteinte moyen",
                'value' => $moyenne !== null ? round($moyenne).'%' : 'N/A',
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => $moyenne === null || $moyenne >= 90,
                'note' => 'Objectifs avec un montant cible renseigné, pro-rata du mois.',
                'icon' => 'RefreshCcw',
                'color' => 'cyan',
                'highlight' => $moyenne !== null && $moyenne < 80,
            ],
            [
                'key' => 'en_retard',
                'label' => 'Objectifs en retard',
                'value' => (string) $enRetard,
                'change' => '—',
                'changeDirection' => $enRetard > 0 ? 'up' : 'down',
                'changeGood' => $enRetard === 0,
                'note' => "Moins de 80 % de l'objectif pro-rata atteint.",
                'icon' => 'AlertTriangle',
                'color' => 'amber',
                'highlight' => $enRetard > 0,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'periode' => ['required', 'date'],
            'portee' => ['required', 'string', Rule::in(array_map(fn (SalesTargetScope $s) => $s->value, SalesTargetScope::cases()))],
            'portee_reference' => ['required_unless:portee,global', 'nullable', 'string', 'max:255'],
            'quantite_cible' => ['nullable', 'numeric', 'min:0'],
            'montant_cible_dh' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'periode.required' => 'La période est obligatoire.',
            'periode.date' => 'La période doit être une date valide.',
            'portee.required' => 'La portée est obligatoire.',
            'portee.in' => 'La portée doit être global, gamme, marque ou produit.',
            'portee_reference.required_unless' => 'La référence de la portée est obligatoire pour cette portée.',
            'quantite_cible.numeric' => 'La quantité cible doit être un nombre.',
            'montant_cible_dh.numeric' => 'Le montant cible doit être un nombre.',
        ];
    }
}
