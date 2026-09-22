<?php

namespace App\Http\Controllers;

use App\Enums\DlcEscalationLevel;
use App\Models\DlcRiskAssessment;
use App\Models\Product;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Suivi DLC" screen (the new DLC/expiry loss-prevention module) —
 * resources/js/Pages/Dlc.jsx, built from scratch (no prior mock covers this
 * — confirmed against docs/frontend-inventory.md before writing it). Reads
 * back App\Jobs\RecalculateDlcRisk's persisted `dlc_risk_assessments`
 * (computed by App\Services\Dlc\DlcRiskAnalyzer) and renders — this
 * controller does no analysis itself, per CLAUDE.md ("les contrôleurs :
 * valider, appeler un service, retourner Inertia::render()").
 *
 * Feature-gated: invisible in SidebarNav.jsx unless the company has at
 * least one perishable product (see App\Http\Middleware\
 * HandleInertiaRequests::share()), but the route itself still exists for
 * direct navigation/tests — a company with no perishable products hitting
 * this URL directly is redirected to /dashboard with a neutral flash
 * message rather than shown a broken/empty page.
 */
class DlcController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $companyId = $request->user()->company_id;

        $aDesProduitsPerissables = Product::where('company_id', $companyId)
            ->where('perissable', true)
            ->exists();

        if (! $aDesProduitsPerissables) {
            return redirect()->route('dashboard')->with(
                'success',
                "Le suivi DLC n'est pas applicable : aucun produit périssable n'est enregistré pour votre entreprise.",
            );
        }

        $lots = DlcRiskAssessment::where('company_id', $companyId)
            ->with(['product', 'stockItem'])
            ->get()
            ->filter(fn (DlcRiskAssessment $a): bool => $a->product !== null && $a->stockItem !== null)
            // Sorted by urgency: escalation level first (Liquidation on
            // top), then ratio ascending within the same level (a null
            // ratio — zero-velocity edge case, see DlcRiskAnalyzer — sorts
            // first: it's the most urgent case, "jamais" beats any finite
            // number).
            ->sort(function (DlcRiskAssessment $a, DlcRiskAssessment $b): int {
                $parNiveau = $b->niveau_escalade->rang() <=> $a->niveau_escalade->rang();

                return $parNiveau !== 0 ? $parNiveau : ($this->ratioTri($a) <=> $this->ratioTri($b));
            })
            ->values();

        return Inertia::render('Dlc', [
            'dlcStats' => $this->buildStats($lots),
            'dlcLots' => $lots->map(fn (DlcRiskAssessment $a) => $this->presentLot($a))->values()->all(),
            'dlcEscalationLabels' => collect(DlcEscalationLevel::cases())
                ->mapWithKeys(fn (DlcEscalationLevel $n) => [$n->value => $n->label()])
                ->all(),
        ]);
    }

    private function ratioTri(DlcRiskAssessment $a): float
    {
        return $a->ratio !== null ? (float) $a->ratio : -1.0;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, DlcRiskAssessment>  $lots
     * @return array<int, array<string, mixed>>
     */
    private function buildStats($lots): array
    {
        $total = $lots->count();
        $liquidation = $lots->where('niveau_escalade', DlcEscalationLevel::Liquidation)->count();
        $destockage = $lots->where('niveau_escalade', DlcEscalationLevel::Destockage)->count();
        $valeurTotale = (float) $lots->sum(fn (DlcRiskAssessment $a) => (float) $a->valeur_a_risque);

        // Icon/color values are deliberately restricted to the exact sets
        // already wired in resources/js/components/logistics-dashboard/
        // KpiCard.jsx's `icons`/`colorMap` objects (Boxes, ClipboardList,
        // Truck, AlertTriangle, Euro, RefreshCcw, Warehouse, Users,
        // ShoppingCart, Clock3, PackageCheck, FileClock — blue, violet,
        // cyan, amber, emerald): that frozen component has no "red"/
        // "CalendarClock"/"AlertOctagon" entries, and per CLAUDE.md this
        // controller must feed the existing component's existing props,
        // never invent new ones it doesn't render.
        return [
            [
                'key' => 'lots',
                'label' => 'Lots à surveiller',
                'value' => (string) $total,
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => true,
                'note' => 'Lots périssables actuellement analysés.',
                'icon' => 'ClipboardList',
                'color' => 'cyan',
            ],
            [
                'key' => 'liquidation',
                'label' => 'En liquidation',
                'value' => (string) $liquidation,
                'change' => '—',
                'changeDirection' => $liquidation > 0 ? 'up' : 'down',
                'changeGood' => $liquidation === 0,
                'note' => 'Lots au niveau d\'urgence maximal.',
                'icon' => 'AlertTriangle',
                'color' => 'amber',
                'highlight' => $liquidation > 0,
            ],
            [
                'key' => 'destockage',
                'label' => 'En déstockage',
                'value' => (string) $destockage,
                'change' => '—',
                'changeDirection' => $destockage > 0 ? 'up' : 'down',
                'changeGood' => $destockage === 0,
                'note' => 'Lots qui ne s\'écouleront pas à temps sans action.',
                'icon' => 'FileClock',
                'color' => 'amber',
            ],
            [
                'key' => 'valeur',
                'label' => 'Valeur totale à risque',
                'value' => $this->formatMontant($valeurTotale),
                'change' => '—',
                'changeDirection' => 'up',
                'changeGood' => false,
                'note' => 'Quantité non écoulée projetée × prix d\'achat.',
                'icon' => 'Euro',
                'color' => 'violet',
            ],
        ];
    }

    private function formatMontant(float $valeur): string
    {
        return Money::dhAbrege($valeur);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentLot(DlcRiskAssessment $a): array
    {
        return [
            'id' => $a->id,
            'sku' => $a->product->reference,
            'product' => $a->product->designation,
            'lot' => $a->stockItem->lot ?? sprintf('Lot #%d', $a->stockItem->id),
            'dlc' => FrenchDateFormatter::jourMois($a->stockItem->dlc),
            'joursRestants' => $a->jours_restants,
            'quantiteDisponible' => (float) $a->stockItem->quantite_disponible,
            'quantiteNonEcoulee' => (float) $a->quantite_non_ecoulee,
            'valeurARisque' => (float) $a->valeur_a_risque,
            'ratio' => $a->ratio !== null ? (float) $a->ratio : null,
            'niveauEscalade' => $a->niveau_escalade->value,
            'confiance' => $a->confiance,
            'explication' => $a->explication,
            'actionRecommandee' => $a->action_recommandee,
        ];
    }
}
