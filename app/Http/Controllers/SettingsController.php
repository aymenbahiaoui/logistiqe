<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\CompanySettings;
use App\Models\ConsoleImpersonationToken;
use App\Models\User;
use App\Services\Plans\QuotaTracker;
use App\Services\Plans\Results\QuotaResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Paramètres" screen — /parametres. Wires the existing mock
 * resources/js/components/logistics-dashboard/pages/SettingsPage.jsx (see
 * docs/frontend-inventory.md) into a real Inertia page
 * (resources/js/Pages/Parametres.jsx).
 *
 * Per this task's explicit scope, there is no complete "settings" backing
 * story yet (`CompanySettings` — see App\Models\CompanySettings — only holds
 * Agent Stock's classification thresholds, not general profile/company
 * preferences). Only what's cheaply and genuinely real is wired into
 * `settingsProfile`: the authenticated user's name/email/role (already
 * available on `$request->user()`, the same source as the shared
 * `auth.user` Inertia prop — see App\Http\Middleware\HandleInertiaRequests)
 * and the company's name (same source as the shared `auth.company` prop).
 * `sector` has no backing column anywhere on `Company` (only `name`/`plan`
 * — see App\Models\Company) and is therefore sent as `null` rather than
 * fabricated; the frontend shows it read-only as « non disponible ».
 *
 * The "Profil" card (name/email) is genuinely persisted via
 * updateProfil(). The former client-only fake save, the mock
 * notification toggles and the mock "Intégrations" card (no backing table
 * anywhere) were removed from the page rather than left pretending.
 *
 * `contraintesCommerciales` (Prompt 20 §4 — marge minimale, remise
 * maximale, budget promotionnel) IS real and persisted, the first genuinely
 * saved card on this page: a new "Contraintes commerciales" card was added
 * to Parametres.jsx, built from the same `card`/`input`/`label` classes the
 * page already defines (the same "grow a page from its own established
 * classes" precedent as Achats.jsx/Fournisseurs.jsx — see those
 * controllers' docblocks).
 */
class SettingsController extends Controller
{
    public function __construct(private readonly QuotaTracker $quotaTracker) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $company = $user->company;

        $settings = $company !== null ? CompanySettings::forCompany($company->id) : null;

        return Inertia::render('Parametres', [
            'settingsProfile' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role !== null ? $this->roleLabel($user->role) : '—',
                'company' => $company?->name ?? '—',
                'sector' => null,
            ],
            // Prompt 16 — current plan + quantitative usage, so the
            // dirigeant can see where they stand without needing to hit a
            // limit first. Not shared globally via HandleInertiaRequests
            // (unlike `auth.company.plan`/`features`): these three counts
            // are only relevant on this one screen, so they're computed
            // here rather than adding queries to every request.
            'plan' => $company !== null ? [
                'label' => $company->plan->label(),
                'quotas' => [
                    'produits' => $this->quotaEnTableau($this->quotaTracker->produits($company->id)),
                    'imports' => $this->quotaEnTableau($this->quotaTracker->importsCeMois($company->id)),
                    'appelsIa' => $this->quotaEnTableau($this->quotaTracker->appelsIaCeMois($company->id)),
                ],
            ] : null,
            'contraintesCommerciales' => $settings !== null ? [
                'margeMinimalePourcentage' => (float) $settings->marge_minimale_pourcentage,
                'remiseMaximalePourcentage' => (float) $settings->remise_maximale_pourcentage,
                'budgetPromotionnelMensuelDh' => (float) $settings->budget_promotionnel_mensuel_dh,
                'seuilAbsorptionPourcentage' => (float) $settings->seuil_absorption_pourcentage,
                'seuilRemiseAutorisationManagerPourcentage' => (float) $settings->seuil_remise_autorisation_manager_pourcentage,
                'seuilRemiseAutorisationOwnerPourcentage' => (float) $settings->seuil_remise_autorisation_owner_pourcentage,
            ] : null,
            // Intelligence Logistique Console (back-office éditeur, dépôt
            // séparé) — "le client lui-même doit pouvoir voir dans ses
            // paramètres l'historique de ces sessions" : la ligne du jeton
            // EST le journal (voir docs/architecture-console.md §5 côté
            // Console), lue ici en lecture seule, jamais dupliquée dans une
            // table de ce projet.
            'sessionsSupport' => $company !== null ? $this->sessionsSupport($company->id) : [],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sessionsSupport(int $companyId): array
    {
        return ConsoleImpersonationToken::where('company_id', $companyId)
            ->whereNotNull('consomme_le')
            ->orderByDesc('consomme_le')
            ->limit(20)
            ->get()
            ->map(fn (ConsoleImpersonationToken $t) => [
                'id' => $t->id,
                'motif' => $t->motif,
                'consommeLe' => $t->consomme_le?->format('Y-m-d H:i'),
                'revoqueLe' => $t->revoque_le?->format('Y-m-d H:i'),
                'revoquePar' => $t->revoque_par,
                'active' => $t->revoque_le === null && now()->lessThan($t->consomme_le->addMinutes(60)),
            ])
            ->values()
            ->all();
    }

    public function revoquerSessionSupport(Request $request, ConsoleImpersonationToken $consoleImpersonationToken): RedirectResponse
    {
        if ($consoleImpersonationToken->company_id !== $request->user()->company_id) {
            abort(404);
        }

        if ($consoleImpersonationToken->revoque_le === null) {
            $consoleImpersonationToken->update([
                'revoque_le' => now(),
                'revoque_par' => "client:{$request->user()->email}",
            ]);
        }

        return back()->with('success', 'Session de support terminée.');
    }

    /**
     * Persists the "Profil" card (name + email of the authenticated user) —
     * replaces the former client-only fake save. Company name and sector are
     * displayed read-only on the page: no screen of this product lets a
     * client rename its company, and `sector` has no backing column.
     */
    public function updateProfil(Request $request): RedirectResponse
    {
        $user = $request->user();

        $donnees = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'email.required' => 'L\'email est obligatoire.',
            'email.lowercase' => 'L\'email doit être en minuscules.',
            'email.email' => 'L\'email est invalide.',
            'email.unique' => 'Cet email est déjà utilisé par un autre compte.',
        ]);

        $user->update($donnees);

        return back()->with('success', 'Profil mis à jour.');
    }

    public function updateContraintesCommerciales(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'marge_minimale_pourcentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'remise_maximale_pourcentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'budget_promotionnel_mensuel_dh' => ['required', 'numeric', 'min:0'],
            'seuil_absorption_pourcentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'seuil_remise_autorisation_manager_pourcentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'seuil_remise_autorisation_owner_pourcentage' => ['required', 'numeric', 'min:0', 'max:100', 'gte:seuil_remise_autorisation_manager_pourcentage'],
        ], [
            'marge_minimale_pourcentage.required' => 'La marge minimale est obligatoire.',
            'marge_minimale_pourcentage.numeric' => 'La marge minimale doit être un nombre.',
            'marge_minimale_pourcentage.max' => 'La marge minimale ne peut pas dépasser 100 %.',
            'remise_maximale_pourcentage.required' => 'La remise maximale est obligatoire.',
            'remise_maximale_pourcentage.numeric' => 'La remise maximale doit être un nombre.',
            'remise_maximale_pourcentage.max' => 'La remise maximale ne peut pas dépasser 100 %.',
            'budget_promotionnel_mensuel_dh.required' => 'Le budget promotionnel est obligatoire.',
            'budget_promotionnel_mensuel_dh.numeric' => 'Le budget promotionnel doit être un nombre.',
            'seuil_absorption_pourcentage.required' => 'Le seuil d\'absorption est obligatoire.',
            'seuil_absorption_pourcentage.numeric' => 'Le seuil d\'absorption doit être un nombre.',
            'seuil_remise_autorisation_manager_pourcentage.required' => 'Le seuil d\'autorisation Manager est obligatoire.',
            'seuil_remise_autorisation_manager_pourcentage.numeric' => 'Le seuil d\'autorisation Manager doit être un nombre.',
            'seuil_remise_autorisation_owner_pourcentage.required' => 'Le seuil d\'autorisation Owner est obligatoire.',
            'seuil_remise_autorisation_owner_pourcentage.numeric' => 'Le seuil d\'autorisation Owner doit être un nombre.',
            'seuil_remise_autorisation_owner_pourcentage.gte' => 'Le seuil Owner doit être supérieur ou égal au seuil Manager.',
        ]);

        $companyId = $request->user()->company_id;
        $settings = CompanySettings::forCompany($companyId);
        $settings->fill($donnees);
        $settings->company_id = $companyId;
        $settings->save();

        return back()->with('success', 'Contraintes commerciales mises à jour.');
    }

    /**
     * @return array<string, mixed>
     */
    private function quotaEnTableau(QuotaResult $quota): array
    {
        return [
            'utilise' => $quota->utilise,
            'limite' => $quota->limite,
            'label' => $quota->label,
            'limiteAtteinte' => $quota->limiteAtteinte(),
            'approcheLimite' => $quota->approcheLimite(),
            'message' => $quota->message(),
        ];
    }

    private function roleLabel(Role $role): string
    {
        return match ($role) {
            Role::Owner => 'Propriétaire',
            Role::Manager => 'Gestionnaire',
            Role::Operator => 'Opérateur',
        };
    }
}
