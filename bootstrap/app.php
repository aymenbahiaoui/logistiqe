<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Prompt 16 — `feature:dlc`, `feature:achats`, etc. on route groups
        // whose module isn't included in every plan tier (see routes/web.php).
        $middleware->alias([
            'feature' => \App\Http\Middleware\EnsureFeatureIsAvailable::class,
            'company.active' => \App\Http\Middleware\EnsureCompanyNotSuspended::class,
            'support.session' => \App\Http\Middleware\EnsureSupportSessionIsValid::class,
        ]);

        // Intelligence Logistique Console (back-office éditeur, dépôt
        // séparé) — /support/entrer carries its own authenticity proof
        // (selector/verifier + IP/user-agent binding, see
        // App\Http\Controllers\SupportSessionController); it is never
        // reached with a client-issued CSRF token (the form is auto-
        // submitted FROM the Console app), so the standard cross-site
        // check would reject every legitimate call — the same justified
        // exception a signed webhook endpoint would need.
        $middleware->validateCsrfTokens(except: [
            'support/entrer',
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // 3:00 local time: after the nightly import/close-of-day window,
        // well outside business hours for the TPE/PME clients this app
        // targets. No --company filter: forecast:run loops every company
        // internally when none is given.
        $schedule->command('forecast:run')->dailyAt('03:00');

        // 3:05, right after forecast:run: evaluates whichever ForecastSnapshot
        // rows just completed their period (written by forecast:run on a
        // previous day), and generates the corresponding `ecart_prevision`
        // alerts — see App\Console\Commands\EvaluateForecastGapsCommand.
        $schedule->command('forecast:evaluer-ecarts')->dailyAt('03:05');

        // 3:15, right after forecast:run: refreshes per-lot DLC risk (a
        // lot's joursRestants shrinks every day even with zero stock
        // movements) and detects newly-expired lots for the "pertes DLC
        // évitées" ledger — see App\Console\Commands\RecalculateDlcCommand.
        $schedule->command('dlc:recalculer')->dailyAt('03:15');

        // 3:20, right after dlc:recalculer: full-company sweep for Agent
        // Approvisionnement's recurring-lateness alert — see
        // App\Console\Commands\RecalculateSupplierAlertsCommand's docblock
        // for why this complements (rather than replaces) the per-reception
        // trigger in App\Services\Achats\PurchaseOrderReceptionService.
        $schedule->command('fournisseurs:recalculer-alertes')->dailyAt('03:20');

        // 3:25, last in the chain: business plan §5's three-reference
        // sous-performance detection + commercial-action recommendation —
        // runs last so it can read this SAME night's fresh écart-vs-prévision
        // (forecast:evaluer-ecarts) and DlcRiskAssessment (dlc:recalculer)
        // data when deciding a scope's situation/recommended action — see
        // App\Console\Commands\AnalyzeSalesUnderperformanceCommand.
        $schedule->command('ventes:analyser-sous-performance')->dailyAt('03:25');

        // 3:30, last in the chain: business plan §11's geographic analysis
        // — see App\Console\Commands\AnalyzeGeographyCommand.
        $schedule->command('geographie:analyser')->dailyAt('03:30');

        // 3:40, last of all: business plan §15's ROI ledger — runs after
        // every other nightly recompute so a fresh dlc_loss_history entry,
        // a just-resolved geographie_zone alert, etc. are all visible to
        // this same night's calculation. See
        // App\Console\Commands\CalculateRoiCommand.
        $schedule->command('roi:calculer')->dailyAt('03:40');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Standard Inertia error-handling pattern for inertiajs/inertia-laravel
        // ^2.0: render a shared Inertia "Error" page for HTTP error responses
        // outside local/testing, and re-render the current page on a 419
        // (expired session/CSRF) instead of a full Inertia error page.
        $exceptions->respond(function (Response $response, \Throwable $exception, Request $request) {
            if (! app()->environment(['local', 'testing']) && in_array($response->getStatusCode(), [500, 503, 404, 403])) {
                return Inertia::render('Error', ['status' => $response->getStatusCode()])
                    ->toResponse($request)
                    ->setStatusCode($response->getStatusCode());
            }

            if ($response->getStatusCode() === 419) {
                return back()->with([
                    'message' => 'La page a expiré, merci de réessayer.',
                ]);
            }

            return $response;
        });
    })->create();
