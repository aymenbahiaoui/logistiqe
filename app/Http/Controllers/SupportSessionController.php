<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ConsoleImpersonationToken;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * the client-side half of impersonation (docs/architecture-console.md §5/§6
 * in that other repo). The Console never opens a session in this app
 * directly; it hands the browser an auto-submitting POST form carrying a
 * one-time selector/secret pair, and this controller does the rest.
 *
 * ## Why POST, never GET
 *
 * A GET /support/entrer/{jeton} would put the bearer secret in the URL —
 * reverse-proxy access logs, browser history, and the Referer header would
 * all see it. The Console's redirect is therefore an auto-submitted HTML
 * form (POST), and this route is excepted from CSRF verification
 * (bootstrap/app.php) since it carries its own authenticity proof instead
 * (the selector/secret pair, plus the IP/user-agent binding below) — the
 * same justified exception a signed webhook endpoint needs.
 *
 * ## Why entry alone isn't enough — binding to the bearer
 *
 * Signature + single use + a 2-minute expiry still don't prove WHO is
 * presenting the token: a value captured in that window (proxy logs,
 * browser history, a rogue extension) would open a full session from any
 * machine. Every check below that can reject silently on a MISMATCH
 * (rather than a missing/invalid token) is exactly this: IP and user-agent
 * must match what was recorded at issuance, or the attempt is refused —
 * this is intentionally NOT relaxed to "warn but allow".
 *
 * ## Why a real Auth::login(), not a synthetic view
 *
 * Rather than duplicate every client screen behind a read-only "support"
 * variant, this authenticates a REAL user of the target company (its
 * earliest Owner, deterministic) so the whole app — every page, every
 * CompanyScope query — works completely unmodified. What marks this as a
 * support session rather than a real login is the `support_session` array
 * this controller writes to the PHP session, which
 * App\Http\Middleware\EnsureSupportSessionIsValid reads on every
 * subsequent request (never cached, so a revocation from either side takes
 * effect on the very next request) to block any non-GET and to end the
 * session the moment it expires or is revoked.
 */
class SupportSessionController extends Controller
{
    private const DUREE_SESSION_MINUTES = 60;

    public function entrer(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'selecteur' => ['required', 'string'],
            'secret' => ['required', 'string'],
        ]);

        $echec = fn () => redirect()->route('login')->with('error', "Ce lien d'accès n'est plus valide.");

        $jeton = ConsoleImpersonationToken::where('selecteur', $donnees['selecteur'])->first();

        if ($jeton === null || ! $jeton->verifierSecret($donnees['secret'])) {
            return $echec();
        }

        if ($jeton->dejaConsomme() || $jeton->estExpire() || $jeton->estRevoque()) {
            return $echec();
        }

        if (! hash_equals($jeton->ip_emission, $request->ip() ?? '')) {
            return $echec();
        }

        $hachageUaRequete = hash('sha256', $request->userAgent() ?? '');
        if (! hash_equals($jeton->user_agent_hash_emission, $hachageUaRequete)) {
            return $echec();
        }

        $utilisateur = User::where('company_id', $jeton->company_id)->where('role', Role::Owner->value)->first()
            ?? User::where('company_id', $jeton->company_id)->first();

        if ($utilisateur === null) {
            return $echec();
        }

        $jeton->update([
            'consomme_le' => now(),
            'ip_consommation' => $request->ip(),
        ]);

        Auth::login($utilisateur);
        $request->session()->regenerate();

        $expireA = now()->addMinutes(self::DUREE_SESSION_MINUTES);

        $request->session()->put('support_session', [
            'token_id' => $jeton->id,
            'motif' => $jeton->motif,
            'expire_at' => $expireA->toIso8601String(),
        ]);

        return redirect()->route('dashboard')->with('success', 'Session de support ouverte.');
    }

    /**
     * Voluntary exit, from the banner's "Quitter" button — a plain GET
     * (never blocked by EnsureSupportSessionIsValid, which only restricts
     * non-GET requests) since ending your own support session is not a
     * mutation of the company's data.
     */
    public function quitter(Request $request): RedirectResponse
    {
        $request->session()->forget('support_session');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Session de support terminée.');
    }
}
