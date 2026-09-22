<?php

namespace App\Http\Controllers;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Services\Alerts\AlertEngine;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Journal d'alertes" screen (resources/js/Pages/AlertsJournal.jsx, moved
 * from the pre-built mocks — resources/js/components/dashboard/
 * ActivityLogPage.jsx for the filterable-list-with-segmented-filters
 * pattern, resources/js/components/logistics-dashboard/AlertsPanel.jsx for
 * the icon/color-by-niveau treatment — see docs/frontend-inventory.md) plus
 * the three user actions on an Alert. Every mutation here: validate ->
 * mutate the Alert -> log the corresponding App\Models\AlertHistoryEntry via
 * App\Services\Alerts\AlertEngine::consignerEvenement() (the SAME method the
 * engine's own automatic transitions use, so history logging is never
 * skipped) -> redirect()->back() with a French flash message, per
 * CLAUDE.md.
 *
 * Cross-company protection: `Alert` uses App\Models\Concerns\BelongsToCompany
 * (App\Models\Scopes\CompanyScope), so the implicit `{alert}` route-model
 * binding below already 404s on another company's alert id for an
 * authenticated user — the same mechanism every other scoped-model
 * controller in this codebase (e.g. StockClassificationController) already
 * relies on. No separate manual company_id check is added here, to stay
 * consistent with that established convention; see
 * tests/Feature/AlertControllerTest.php for the explicit cross-company test
 * this relies on.
 */
class AlertController extends Controller
{
    public function __construct(private readonly AlertEngine $alertEngine) {}

    public function index(Request $request): Response
    {
        $companyId = $request->user()->company_id;

        $filtres = [
            'agent' => $request->query('agent'),
            'niveau' => $request->query('niveau'),
            'statut' => $request->query('statut'),
            'date_debut' => $request->query('date_debut'),
            'date_fin' => $request->query('date_fin'),
        ];

        $query = Alert::where('company_id', $companyId);

        if (! empty($filtres['agent'])) {
            $query->where('agent_emetteur', $filtres['agent']);
        }

        if (! empty($filtres['niveau'])) {
            $query->where('niveau', $filtres['niveau']);
        }

        if (! empty($filtres['statut'])) {
            $query->where('statut', $filtres['statut']);
        }

        if (! empty($filtres['date_debut'])) {
            $query->whereDate('created_at', '>=', $filtres['date_debut']);
        }

        if (! empty($filtres['date_fin'])) {
            $query->whereDate('created_at', '<=', $filtres['date_fin']);
        }

        $alertes = $query->orderByDesc('derniere_detection_le')->orderByDesc('id')->limit(200)->get();

        return Inertia::render('AlertsJournal', [
            'alertes' => $alertes->map(fn (Alert $alert): array => $this->presentAlert($alert))->values()->all(),
            'filtres' => $filtres,
            'filtreOptions' => [
                'agents' => Alert::where('company_id', $companyId)->distinct()->orderBy('agent_emetteur')
                    ->pluck('agent_emetteur')->values()->all(),
                'niveaux' => collect(AlertLevel::cases())->map(fn (AlertLevel $n) => ['value' => $n->value, 'label' => $this->labelNiveau($n)])->all(),
                'statuts' => collect(AlertStatus::cases())->map(fn (AlertStatus $s) => ['value' => $s->value, 'label' => $this->labelStatut($s)])->all(),
            ],
        ]);
    }

    public function marquerTraitee(Request $request, Alert $alert): RedirectResponse
    {
        $alert->statut = AlertStatus::Traitee;
        $alert->save();

        $this->alertEngine->consignerEvenement($alert, 'marquee_traitee', null, $request->user()->id);

        return back()->with('success', 'Alerte marquée comme traitée.');
    }

    public function ignorer(Request $request, Alert $alert): RedirectResponse
    {
        $donnees = $request->validate([
            'motif' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $alert->statut = AlertStatus::Ignoree;
        $alert->motif_ignoree = $donnees['motif'];
        $alert->save();

        $this->alertEngine->consignerEvenement($alert, 'ignoree', ['motif' => $donnees['motif']], $request->user()->id);

        return back()->with('success', 'Alerte ignorée.');
    }

    public function reporter(Request $request, Alert $alert): RedirectResponse
    {
        $donnees = $request->validate([
            'reportee_jusqu_au' => ['required', 'date', 'after:today'],
        ]);

        $alert->reportee_jusqu_au = $donnees['reportee_jusqu_au'];
        $alert->save();

        $this->alertEngine->consignerEvenement(
            $alert,
            'reportee',
            ['reportee_jusqu_au' => $donnees['reportee_jusqu_au']],
            $request->user()->id,
        );

        return back()->with('success', sprintf('Alerte reportée au %s.', FrenchDateFormatter::jourMois(new DateTimeImmutable($donnees['reportee_jusqu_au']))));
    }

    /**
     * @return array<string, mixed>
     */
    private function presentAlert(Alert $alert): array
    {
        return [
            'id' => $alert->id,
            'type' => $alert->type,
            'agentEmetteur' => $alert->agent_emetteur,
            'niveau' => $alert->niveau->value,
            'niveauLabel' => $this->labelNiveau($alert->niveau),
            'titre' => $alert->titre,
            'explication' => $alert->explication,
            'actionRecommandee' => $alert->action_recommandee,
            'echeance' => $alert->echeance !== null ? FrenchDateFormatter::echeanceRelative($alert->echeance) : null,
            'statut' => $alert->statut->value,
            'statutLabel' => $this->labelStatut($alert->statut),
            'motifIgnoree' => $alert->motif_ignoree,
            'reporteeJusquAu' => $alert->reportee_jusqu_au?->format('Y-m-d'),
            'premiereDetectionLe' => $alert->premiere_detection_le?->format('Y-m-d H:i'),
            'derniereDetectionLe' => $alert->derniere_detection_le?->format('Y-m-d H:i'),
        ];
    }

    private function labelNiveau(AlertLevel $niveau): string
    {
        return match ($niveau) {
            AlertLevel::Normal => 'Normal',
            AlertLevel::Vigilance => 'Vigilance',
            AlertLevel::ActionRequise => 'Action requise',
        };
    }

    private function labelStatut(AlertStatus $statut): string
    {
        return match ($statut) {
            AlertStatus::Ouverte => 'Ouverte',
            AlertStatus::Traitee => 'Traitée',
            AlertStatus::Ignoree => 'Ignorée',
        };
    }
}
