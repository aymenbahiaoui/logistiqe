import { ShoppingCart, Package, Warehouse, Truck, PackageCheck, ChevronRight } from "lucide-react";
import { logisticsFlow, pendingDeliveries } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";
import Panel from "../ui/Panel";

const icons = { ShoppingCart, Package, Warehouse, Truck, PackageCheck };

/**
 * Flow stages as a horizontal sequence (mock data, audit/known-debt.md A4,
 * shown as found). Each stage: icon, completion %, label, metric. Stages are
 * joined by a 1px line and a chevron (mirrored in RTL); the last step is the
 * pending-deliveries count.
 */
export default function LogisticsFlow() {
  const t = useT(dashboardDict);
  return (
    <Panel title={t.flowTitle}>
      <ol className="flex items-start overflow-x-auto pb-1">
        {logisticsFlow.map((step) => {
          const Icon = icons[step.icon];
          return (
            <li key={step.key} className="flex items-start">
              <div className="flex w-28 shrink-0 flex-col items-center text-center">
                <span className="flex h-10 w-10 items-center justify-center rounded-md border border-line bg-raised">
                  <Icon aria-hidden="true" className="h-5 w-5 text-accent-text" />
                </span>
                <p className="num mt-2 text-heading font-semibold text-fg">{step.percent}%</p>
                <p className="text-meta font-medium text-fg-secondary">{tr(t, step.label)}</p>
                <p className="mt-0.5 text-label text-fg-muted">{tr(t, step.metric)}</p>
              </div>
              <span aria-hidden="true" className="flex w-8 shrink-0 items-center justify-center pt-4">
                <span className="h-px w-4 bg-line-strong" />
                <ChevronRight className="-ms-1 h-3.5 w-3.5 text-fg-muted rtl:rotate-180" />
              </span>
            </li>
          );
        })}
        <li className="flex w-20 shrink-0 flex-col items-center text-center">
          <span className="num flex h-10 w-10 items-center justify-center rounded-md border border-dashed border-line-strong text-body font-semibold text-fg-secondary">
            {pendingDeliveries}
          </span>
          <p className="mt-2 text-label text-fg-muted">{t.pendingDeliveries}</p>
        </li>
      </ol>
    </Panel>
  );
}
