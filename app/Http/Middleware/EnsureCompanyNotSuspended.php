<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * `companies.suspended_at` n'est écrit QUE par le back-office (GRANT limité
 * à cette colonne, voir docs/architecture-console.md §1 dans ce dépôt-là) ;
 * ce middleware est la seule chose côté client qui en tient compte.
 *
 * Appliqué à TOUT le groupe `auth` (routes/web.php), pas seulement à la
 * connexion : une session déjà ouverte au moment de la suspension est
 * coupée à sa PROCHAINE requête, jamais seulement à sa prochaine tentative
 * de connexion — c'est le point explicitement corrigé par le donneur
 * d'ordre ("un utilisateur déjà connecté... continuerait sa session").
 *
 * Bypass délibéré pendant une session de support (App\Http\Middleware\
 * EnsureSupportSessionIsValid) : l'éditeur doit justement pouvoir inspecter
 * une société suspendue, avant ou après la suspension — ce n'est pas une
 * faille, c'est la raison d'être du support en lecture seule.
 */
class EnsureCompanyNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('support_session')) {
            return $next($request);
        }

        $companyId = $request->user()?->company_id;

        // A fresh lookup, never $request->user()->company: within a single
        // request/test-run, an already-resolved BelongsTo relation on the
        // authenticated user instance would otherwise cache a now-stale
        // (pre-suspension) row — the whole point of this check is to catch
        // a suspension that just happened.
        $company = $companyId !== null ? Company::find($companyId) : null;

        if ($company !== null && $company->suspended_at !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Ce compte est suspendu. Contactez votre administrateur.');
        }

        return $next($request);
    }
}
