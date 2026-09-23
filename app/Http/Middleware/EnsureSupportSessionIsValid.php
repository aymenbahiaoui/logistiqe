<?php

namespace App\Http\Middleware;

use App\Models\ConsoleImpersonationToken;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * applies to the whole `auth` route group. A no-op unless the current PHP
 * session carries a `support_session` array (written only by
 * App\Http\Controllers\SupportSessionController::entrer()).
 *
 * Two independent checks, both re-evaluated on EVERY request rather than
 * once at entry:
 * 1. Still within its 60-minute window and not revoked (a fresh
 *    App\Models\ConsoleImpersonationToken lookup, never trusting a cached
 *    value in the session itself) — a revocation from the Console's
 *    "Terminer la session" button or the client's own Paramètres screen
 *    therefore takes effect on the very next request, not at the
 *    session's natural end. Failing this check ENDS the session (logout).
 * 2. Read-only: any request that isn't GET/HEAD is refused with a flash
 *    error, same convention as App\Http\Middleware\EnsureFeatureIsAvailable
 *    — but the session itself stays open, since one blocked write attempt
 *    is not the same thing as the session ending.
 */
class EnsureSupportSessionIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        $support = $request->session()->get('support_session');

        if ($support === null) {
            return $next($request);
        }

        if (CarbonImmutable::parse($support['expire_at'])->isPast() || ! $this->jetonEncoreValide($support['token_id'])) {
            return $this->terminerSession($request);
        }

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return back()->with('error', 'Lecture seule pendant une session de support.');
        }

        return $next($request);
    }

    private function jetonEncoreValide(int $tokenId): bool
    {
        $jeton = ConsoleImpersonationToken::find($tokenId);

        return $jeton !== null && $jeton->sessionEncoreValide();
    }

    private function terminerSession(Request $request): Response
    {
        $request->session()->forget('support_session');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('error', 'Session de support terminée.');
    }
}
