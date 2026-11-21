<?php

namespace App\Http\Middleware;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Product;
use App\Models\User;
use App\Services\Plans\FeatureGate;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value,
                ] : null,
                'company' => $user?->company ? [
                    'id' => $user->company->id,
                    'name' => $user->company->name,
                    'plan' => $user->company->plan?->value,
                    'planLabel' => $user->company->plan?->label(),
                    // Feature gate for the "Suivi DLC" module (see
                    // resources/js/components/logistics-dashboard/
                    // SidebarNav.jsx and App\Http\Controllers\DlcController):
                    // the whole module is invisible/irrelevant for a company
                    // with zero perishable products. A cheap `exists()`
                    // check, shared here rather than computed per-page, so
                    // every page (not just the DLC page itself) can
                    // conditionally render the nav entry.
                    'aDesProduitsPerissables' => Product::where('company_id', $user->company->id)
                        ->where('perissable', true)
                        ->exists(),
                    // Prompt 16 — which modules this company's plan
                    // includes, so the frontend can grey out/hide an
                    // element without ever being the sole barrier (the
                    // `feature:xxx` route middleware and per-action
                    // FeatureGate checks are the real enforcement — see
                    // App\Services\Plans\FeatureGate). Pure enum logic, no
                    // extra query beyond the already-loaded `$user->company`.
                    'features' => app(FeatureGate::class)->pourPlan($user->company->plan),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'unreadAlertsCount' => $this->unreadAlertsCount($user),
            // Intelligence Logistique Console (back-office éditeur, dépôt
            // séparé) — read directly from the PHP session (never re-hits
            // the database on every request), so
            // resources/js/components/SupportSessionBanner.jsx can render
            // on every page without each Page component knowing about it —
            // see resources/js/app.jsx's `resolve` wrapper.
            'supportSession' => $request->session()->get('support_session'),
            // Gates environment-only UI such as the demo-account hint on
            // resources/js/Pages/Auth/Login.jsx, which must never render in
            // production (audit/SECURITY.md, item C6).
            'appEnv' => config('app.env'),
        ];
    }

    /**
     * Cheap single-count query (no N+1): `ouverte` alerts for the current
     * user's company, `niveau` in [Vigilance, ActionRequise] only — the
     * product rule means a purely Normal-level alert is never generated in
     * practice, but this is defensive rather than assumed. Excludes any
     * alert currently deferred (`reportee_jusqu_au` in the future) — see
     * App\Http\Controllers\AlertController::reporter(): a deferred alert
     * stays `ouverte` but must not inflate the "needs attention now" badge
     * until its deferral date passes.
     */
    private function unreadAlertsCount(?User $user): int
    {
        if ($user === null || $user->company_id === null) {
            return 0;
        }

        return Alert::where('company_id', $user->company_id)
            ->where('statut', AlertStatus::Ouverte)
            ->whereIn('niveau', [AlertLevel::Vigilance, AlertLevel::ActionRequise])
            ->where(function ($query) {
                $query->whereNull('reportee_jusqu_au')
                    ->orWhereDate('reportee_jusqu_au', '<=', now()->toDateString());
            })
            ->count();
    }
}
