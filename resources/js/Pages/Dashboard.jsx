import LogisticsDashboard from "./LogisticsDashboard";

/**
 * "/dashboard" entry point (App\Http\Controllers\DashboardController).
 *
 * This page used to host a client-side "Mode superviseur global" toggle
 * rendering a fully mocked back-office (companies, billing, activity log,
 * platform settings — resources/js/components/dashboard/*): suspending or
 * reactivating a company there only changed local React state. That
 * back-office now lives in the separate admin project (Intelligence
 * Logistique Console), so the toggle and its mock branch were removed. The
 * component files under components/dashboard/ are intentionally kept for
 * history, just no longer imported.
 */
export default function Dashboard({ kpis, revenueKpi, alertsFeed, narrative }) {
  return <LogisticsDashboard kpis={kpis} revenueKpi={revenueKpi} alertsFeed={alertsFeed} narrative={narrative} />;
}
