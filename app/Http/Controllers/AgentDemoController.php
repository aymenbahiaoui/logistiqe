<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * "Démo agent IA" screen — /agent-demo.
 *
 * Deliberately prop-less. Unlike every other dashboard page, this one shows
 * a SCRIPTED conversation (canned questions/answers held client-side in
 * resources/js/data/agentDemoScript.js) rather than figures computed from the
 * company's data, so there is no service to call and nothing to defer. The
 * page itself carries a "Démonstration" badge so the scripted exchange is
 * never mistaken for an agent wired to real stock/sales data.
 *
 * It sits under the same ['auth', 'support.session', 'company.active']
 * middleware group as the rest of the dashboard (see routes/web.php) and
 * carries no App\Services\Plans\FeatureGate: it is a presentation surface,
 * available on every plan.
 */
class AgentDemoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('AgentDemo');
    }
}
