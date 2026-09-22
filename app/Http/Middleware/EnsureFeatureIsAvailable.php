<?php

namespace App\Http\Middleware;

use App\Enums\Feature;
use App\Services\Plans\FeatureGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware — `feature:dlc`, `feature:achats`, etc. (see
 * routes/web.php's dlc/achats/zones-stockage/vehicules/livraisons groups).
 * Blocks with a redirect + `flash.error` message, never a raw error/abort,
 * per Prompt 16's explicit requirement — reuses the exact Inertia flash
 * prop already shared by HandleInertiaRequests rather than inventing a new
 * channel or hitting the generic Error.jsx page.
 */
class EnsureFeatureIsAvailable
{
    public function __construct(private readonly FeatureGate $featureGate) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $companyId = $request->user()?->company_id;
        $featureEnum = Feature::from($feature);

        if ($companyId === null || ! $this->featureGate->autorise($companyId, $featureEnum)) {
            $message = $companyId !== null
                ? $this->featureGate->messageBlocage($companyId, $featureEnum)
                : 'Accès non autorisé.';

            return redirect()->route('dashboard')->with('error', $message);
        }

        return $next($request);
    }
}
