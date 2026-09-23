<?php

namespace App\Http\Controllers;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Enums\NiveauAutorisation;
use App\Models\Alert;
use App\Models\CompanySettings;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\AlertNouveauteRanker;
use App\Services\Commercial\AutorisationPolicy;
use App\Services\Forecasting\Support\FrenchDateFormatter;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
    /**
     * French labels for the alert types that can plausibly be grouped
     * (Phase 2 §6) — only used to make a collapsed group's title readable;
     * falls back to the raw type string for anything unmapped.
     *
     * @var array<string, string>
     */
    private const LIBELLES_TYPE = [
        'stock_faible' => 'stock faible',
        'stock_risque_rupture' => 'risque de rupture (stock)',
        'surstock' => 'surstock',
        'rotation_faible' => 'rotation faible',
        'risque_rupture' => 'risque de rupture (prévision)',
        'sous_performance' => 'sous-performance',
        'sous_performance_commerciale' => 'sous-performance commerciale',
        'dlc_risque' => 'risque DLC',
        'retards_recurrents_fournisseur' => 'retards fournisseur récurrents',
        'ecart_prix_fournisseur' => 'écart de prix fournisseur',
        'fifo_violation' => 'violation FIFO',
        'ecart_prevision' => 'écart de prévision',
        'geographie_zone' => 'zone géographique',
    ];

    public function __construct(
        private readonly AlertEngine $alertEngine,
        private readonly AlertNouveauteRanker $nouveauteRanker,
        private readonly AutorisationPolicy $autorisationPolicy,
    ) {}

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

        $alertes = $query->with('validateur')->orderByDesc('derniere_detection_le')->orderByDesc('id')->limit(200)->get();

        $estNouvelle = $this->nouveauteRanker->marquer($companyId, $alertes);
        $seuilRegroupement = (int) CompanySettings::forCompany($companyId)->seuil_regroupement_alertes;

        return Inertia::render('AlertsJournal', [
            'alertes' => $this->grouperEtPresenter($alertes, $estNouvelle, $seuilRegroupement),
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
     * Phase 2 §5 "niveaux d'autorisation" — validates the remise a
     * `sous_performance_commerciale` alert recommends. Server-side is the
     * REAL enforcement (checked here against the role required, stored in
     * `derniere_donnees['niveauAutorisationRequis']` — see
     * App\Services\Commercial\AutorisationPolicy /
     * App\Console\Commands\AnalyzeSalesUnderperformanceCommand); the
     * frontend only hides the button for a role that can't act, the same
     * "greyed out, never the sole barrier" precedent already established for
     * plan-based feature gating (see HandleInertiaRequests's `features`
     * share). `valide_par_user_id`/`valide_le` are plain columns AlertEngine
     * never touches, so they persist across the nightly re-detection that
     * refreshes every other field on this alert (see AlertEngine's own
     * docblock on `derniere_donnees` overwrite semantics).
     */
    public function valider(Request $request, Alert $alert): RedirectResponse
    {
        $niveauRequisValeur = $alert->derniere_donnees['niveauAutorisationRequis'] ?? null;
        $niveauRequis = $niveauRequisValeur !== null ? NiveauAutorisation::from($niveauRequisValeur) : null;

        if ($request->user()->role === null || ! $this->autorisationPolicy->peutValider($request->user()->role, $niveauRequis)) {
            return back()->with('error', sprintf(
                'Seul un %s peut valider cette remise.',
                $niveauRequis?->label() ?? 'utilisateur autorisé',
            ));
        }

        $alert->valide_par_user_id = $request->user()->id;
        $alert->valide_le = CarbonImmutable::now();
        $alert->save();

        $this->alertEngine->consignerEvenement($alert, 'validee', null, $request->user()->id);

        return back()->with('success', 'Remise validée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function presentAlert(Alert $alert, bool $estNouvelle = false): array
    {
        $niveauAutorisationRequisValeur = $alert->derniere_donnees['niveauAutorisationRequis'] ?? null;
        $niveauAutorisationRequis = $niveauAutorisationRequisValeur !== null ? NiveauAutorisation::from($niveauAutorisationRequisValeur) : null;

        return [
            'grouped' => false,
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
            'estNouvelle' => $estNouvelle,
            'niveauAutorisationRequis' => $niveauAutorisationRequis?->value,
            'niveauAutorisationRequisLabel' => $niveauAutorisationRequis?->label(),
            'valideParNom' => $alert->validateur?->name,
            'valideLe' => $alert->valide_le?->format('Y-m-d H:i'),
        ];
    }

    /**
     * Phase 2 §6 — same-type/same-day alerts collapse into one journal entry
     * with an expandable detail once their count reaches the configured
     * threshold (never for a single alert, or a handful — only genuinely
     * repetitive noise); everything else renders exactly as before, one row
     * each. Never touches the underlying `alerts` rows: purely a read-time
     * presentation choice.
     *
     * @param  Collection<int, Alert>  $alertes
     * @param  array<int, bool>  $estNouvelle
     * @return list<array<string, mixed>>
     */
    private function grouperEtPresenter(Collection $alertes, array $estNouvelle, int $seuilRegroupement): array
    {
        $aujourdhui = CarbonImmutable::now()->toDateString();

        /** @var list<array{tri: string, entree: array<string, mixed>}> $entrees */
        $entrees = [];

        foreach ($alertes->groupBy('type') as $type => $groupe) {
            $creesAujourdhui = $groupe->filter(
                fn (Alert $a): bool => $a->premiere_detection_le !== null && $a->premiere_detection_le->toDateString() === $aujourdhui
            );

            if ($creesAujourdhui->count() >= $seuilRegroupement) {
                $entrees[] = [
                    'tri' => (string) ($creesAujourdhui->max(fn (Alert $a) => $a->derniere_detection_le?->format('Y-m-d H:i:s')) ?? ''),
                    'entree' => $this->presentGroupe((string) $type, $creesAujourdhui, $estNouvelle),
                ];

                $reste = $groupe->reject(fn (Alert $a): bool => $creesAujourdhui->contains('id', $a->id));
            } else {
                $reste = $groupe;
            }

            foreach ($reste as $alerte) {
                $entrees[] = [
                    'tri' => (string) ($alerte->derniere_detection_le?->format('Y-m-d H:i:s') ?? ''),
                    'entree' => $this->presentAlert($alerte, $estNouvelle[$alerte->id] ?? false),
                ];
            }
        }

        usort($entrees, fn (array $a, array $b): int => $b['tri'] <=> $a['tri']);

        return array_map(fn (array $e): array => $e['entree'], $entrees);
    }

    /**
     * @param  Collection<int, Alert>  $membres
     * @param  array<int, bool>  $estNouvelle
     * @return array<string, mixed>
     */
    private function presentGroupe(string $type, Collection $membres, array $estNouvelle): array
    {
        $rang = fn (Alert $a): int => match ($a->niveau) {
            AlertLevel::ActionRequise => 2,
            AlertLevel::Vigilance => 1,
            AlertLevel::Normal => 0,
        };

        $plusSevere = $membres->sortByDesc($rang)->first();

        return [
            'grouped' => true,
            'id' => sprintf('groupe-%s-%s', $type, CarbonImmutable::now()->toDateString()),
            'type' => $type,
            'niveau' => $plusSevere->niveau->value,
            'niveauLabel' => $this->labelNiveau($plusSevere->niveau),
            'titre' => sprintf('%d alertes : %s', $membres->count(), self::LIBELLES_TYPE[$type] ?? $type),
            'count' => $membres->count(),
            'detail' => $membres->map(fn (Alert $a) => $this->presentAlert($a, $estNouvelle[$a->id] ?? false))->values()->all(),
            'estNouvelle' => $membres->contains(fn (Alert $a) => $estNouvelle[$a->id] ?? false),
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
