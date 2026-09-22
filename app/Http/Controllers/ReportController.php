<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Rapports" screen — /rapports. Per this task's explicit scope, no
 * "reporting engine" backend concept exists in this codebase yet (no report
 * generation/export feature has been built in any prior prompt) — this
 * controller exists solely to give the mock
 * resources/js/components/logistics-dashboard/pages/ReportsPage.jsx a real,
 * navigable route (resources/js/Pages/Rapports.jsx), rendered with its exact
 * existing mock data untouched (`reportCategories`/`recentReports`, imported
 * directly from resources/js/data/dashboardData.js by the page itself,
 * exactly as the original mock component already did) rather than inventing
 * a reporting/export feature out of scope for this navigation-wiring task.
 */
class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Rapports');
    }
}
