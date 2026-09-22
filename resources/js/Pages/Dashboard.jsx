import { useState, useEffect } from "react";
import {
  LayoutDashboard,
  Building2,
  CreditCard,
  Activity,
  Settings,
  Search,
  Bell,
  LogOut,
  Globe,
  ArrowLeft,
} from "lucide-react";
import Logo from "../components/Logo";
import ThemeToggle from "../components/ThemeToggle";
import SupervisorOverview from "../components/dashboard/SupervisorOverview";
import CompaniesPage from "../components/dashboard/CompaniesPage";
import BillingPage from "../components/dashboard/BillingPage";
import ActivityLogPage from "../components/dashboard/ActivityLogPage";
import SettingsPage from "../components/dashboard/SettingsPage";
import LogisticsDashboard from "./LogisticsDashboard";
import { useLanguage } from "../i18n/LanguageContext";

const supervisorSidebarIcons = [LayoutDashboard, Building2, CreditCard, Activity, Settings];

export default function Dashboard({ kpis, revenueKpi, alertsFeed, narrative }) {
  const { t, lang, toggle } = useLanguage();
  const [role, setRole] = useState("company");
  const [activeIndex, setActiveIndex] = useState(0);
  const [viewedCompany, setViewedCompany] = useState(null);
  const [companies, setCompanies] = useState(t.dashboard.supervisor.companies);

  useEffect(() => {
    setCompanies(t.dashboard.supervisor.companies);
  }, [lang]);

  const d = t.dashboard;
  const isSupervisor = role === "supervisor";

  const changeRole = (next) => {
    setRole(next);
    setActiveIndex(0);
    if (next === "supervisor") setViewedCompany(null);
  };

  const handleManageCompany = (name) => {
    setViewedCompany(name);
    setRole("company");
    setActiveIndex(0);
  };

  const backToPlatform = () => {
    setViewedCompany(null);
    setRole("supervisor");
    setActiveIndex(0);
  };

  const toggleCompanyStatus = (name) => {
    setCompanies((prev) =>
      prev.map((c) =>
        c.name === name ? { ...c, status: c.status === "active" ? "suspended" : "active" } : c
      )
    );
  };

  const renderSupervisorContent = () => {
    switch (activeIndex) {
      case 1:
        return (
          <CompaniesPage
            companies={companies}
            onToggleStatus={toggleCompanyStatus}
            onManageCompany={handleManageCompany}
          />
        );
      case 2:
        return <BillingPage />;
      case 3:
        return <ActivityLogPage />;
      case 4:
        return <SettingsPage />;
      default:
        return (
          <SupervisorOverview
            companies={companies}
            onToggleStatus={toggleCompanyStatus}
            onManageCompany={handleManageCompany}
            onNavigate={setActiveIndex}
          />
        );
    }
  };

  if (!isSupervisor) {
    return (
      <LogisticsDashboard
        viewedCompany={viewedCompany}
        onBackToPlatform={backToPlatform}
        onSwitchToSupervisor={() => changeRole("supervisor")}
        kpis={kpis}
        revenueKpi={revenueKpi}
        alertsFeed={alertsFeed}
        narrative={narrative}
      />
    );
  }

  return (
    <div className="min-h-screen bg-slate-50 dark:bg-navy-950 flex">
      <aside className="hidden lg:flex w-64 shrink-0 flex-col border-r border-slate-200 bg-white dark:border-white/10 dark:bg-navy-900/60 p-6 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
        <div className="flex items-center gap-2 mb-6">
          <Logo className="h-8 w-8" />
          <span className="text-slate-900 dark:text-white font-semibold tracking-wide text-sm leading-none">
            INTELLIGENCE
            <br />
            <span className="text-brand-600 dark:text-brand-400">LOGISTIQUE</span>
          </span>
        </div>

        <div className="mb-6 flex flex-col gap-1 rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/5 p-1 text-xs font-medium">
          <button
            onClick={() => changeRole("company")}
            className="rounded-lg px-3 py-1.5 text-left text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors"
          >
            {d.roleSwitch.company}
          </button>
          <button
            onClick={() => changeRole("supervisor")}
            className="rounded-lg px-3 py-1.5 text-left bg-brand-600 text-white transition-colors"
          >
            {d.roleSwitch.supervisor}
          </button>
        </div>

        <nav className="flex-1 space-y-1">
          {d.supervisor.sidebar.map((label, i) => {
            const Icon = supervisorSidebarIcons[i];
            const active = i === activeIndex;
            return (
              <button
                key={label}
                onClick={() => setActiveIndex(i)}
                className={`w-full flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors ${
                  active
                    ? "bg-brand-50 text-brand-700 dark:bg-brand-600/15 dark:text-brand-300"
                    : "text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white"
                }`}
              >
                <Icon className="h-4.5 w-4.5" />
                {label}
              </button>
            );
          })}
        </nav>

        <button
          onClick={() => changeRole("company")}
          className="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors"
        >
          <LogOut className="h-4.5 w-4.5" />
          {d.logout}
        </button>
      </aside>

      <div className="flex-1 min-w-0">
        <header className="flex items-center gap-4 border-b border-slate-200 dark:border-white/10 px-6 py-4">
          <div className="relative flex-1 max-w-md">
            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
            <input
              type="text"
              placeholder={d.supervisor.searchPlaceholder}
              className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-brand-400/60 transition-colors"
            />
          </div>
          <div className="ml-auto flex items-center gap-3">
            <ThemeToggle />
            <button
              onClick={toggle}
              className="flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors"
            >
              <Globe className="h-4 w-4" />
              {lang === "en" ? "FR" : "EN"}
            </button>
            <button className="relative text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors">
              <Bell className="h-5 w-5" />
              <span className="absolute -top-0.5 -right-0.5 h-2 w-2 rounded-full bg-brand-500" />
            </button>
            <div className="flex items-center gap-2 pl-3 border-l border-slate-200 dark:border-white/10">
              <div className="h-8 w-8 rounded-full bg-brand-600 flex items-center justify-center text-xs font-semibold text-white">
                JD
              </div>
            </div>
          </div>
        </header>

        <main className="p-6 space-y-6">{renderSupervisorContent()}</main>
      </div>
    </div>
  );
}
