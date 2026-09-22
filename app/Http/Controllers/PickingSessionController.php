<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\PickingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Start/stop actions for a `PickingSession` — additive to the existing
 * "Livraisons" screen (see resources/js/Pages/Livraisons.jsx's "Détail des
 * tournées" section), one session per delivery preparation run rather than
 * a dedicated CRUD screen: this is a stopwatch, not a resource to browse.
 *
 * `demarrer()` is idempotent per delivery — if a session is already open
 * (`fin` null) for that delivery, it is reused rather than opening a
 * second concurrent one (a double click / a second tab shouldn't fork the
 * clock). `terminer()` snapshots `nombre_lignes`/`nombre_unites` from the
 * delivery's current lines at that moment — see App\Models\PickingSession's
 * docblock for why this is captured rather than derived later on read.
 */
class PickingSessionController extends Controller
{
    public function demarrer(Request $request, Delivery $delivery): RedirectResponse
    {
        $session = $delivery->pickingSessions()->whereNull('fin')->latest('debut')->first();

        if ($session === null) {
            $delivery->pickingSessions()->create([
                'company_id' => $request->user()->company_id,
                'preparateur_id' => $request->user()->id,
                'zone_principale_id' => $delivery->storage_zone_id,
                'debut' => now(),
            ]);
        }

        return back()->with('success', 'Préparation démarrée.');
    }

    public function terminer(Request $request, Delivery $delivery): RedirectResponse
    {
        $session = $delivery->pickingSessions()->whereNull('fin')->latest('debut')->first();

        if ($session === null) {
            return back()->with('error', 'Aucune préparation en cours pour cette livraison.');
        }

        $delivery->loadMissing('lines.sale');

        $session->update([
            'fin' => now(),
            'nombre_lignes' => $delivery->lines->count(),
            'nombre_unites' => $delivery->lines->sum(fn ($ligne) => (float) ($ligne->sale?->quantite ?? 0)),
        ]);

        return back()->with('success', 'Préparation terminée.');
    }
}
