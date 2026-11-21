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
 *
 * Props are forwarded with a spread rather than listed one by one: this
 * page is a pass-through, and an explicit list silently DROPS any prop
 * DashboardController starts sending (that is exactly how demandChartData
 * first reached LogisticsDashboard as undefined, leaving the demand chart
 * blank even though the controller was serving a correct series).
 */
export default function Dashboard(props) {
  return <LogisticsDashboard {...props} />;
}
