import { Truck } from "lucide-react";
import AppLayout from "../components/layout/AppLayout";
import { Table, Th, Td } from "../components/ui/table/Table";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { routeSheetDict } from "../i18n/pages/analytics";

/**
 * "Feuille de route" — /livraisons/{delivery}/feuille-de-route
 * (App\Http\Controllers\DeliveryController::feuilleDeRoute()).
 *
 * A dedicated, print-friendly page per vehicle/day rather than a toggle on
 * Livraisons.jsx, so a driver/dispatcher can open exactly one tournée in a
 * new tab and print just that. Shell (TopBar / SidebarNav / Footer /
 * mobile-nav handling) and the visible card/table content are copied
 * verbatim from resources/js/Pages/Livraisons.jsx's "Détail des tournées"
 * section — the established convention in this design system (see e.g.
 * Forecast.jsx/Achats.jsx's own docblocks for the same "shell copied
 * verbatim" precedent).
 *
 * Printing itself is a genuinely NEW concern with no existing precedent to
 * copy from anywhere in this codebase (see docs/frontend-inventory.md — no
 * prior page renders a `@media print` rule), so per CLAUDE.md's fallback
 * allowance for real data/behaviour that doesn't fit the frozen design, only
 * the print behaviour is new: Tailwind's built-in `print:hidden` utility
 * (shipped by default, no config/CSS file change needed) hides the
 * navigation chrome (TopBar, SidebarNav, Footer, the "Feuille de route"
 * button itself) when printing, leaving just the ordered stop list and a
 * plain-text header — no new global stylesheet was touched.
 */
export default function FeuilleDeRoute({ tournee }) {
  const t = useT(routeSheetDict);
  const common = useT(dashboardDict);
  const { locale } = useLanguage();

  return (
    <AppLayout>
          <div className="print:mb-6">
            <h1 className="text-title font-semibold text-fg print:text-black">
              {t.title} · {tournee.ref}
            </h1>
            <p className="text-body text-fg-muted print:text-black">
              {t.vehicle} : {tournee.vehicleNom} · {t.zone} : {tournee.zoneNom} · {t.date} : {tournee.date} · {t.status} :{" "}
              {tr(common, tournee.statutLabel)} · {t.fill} : {tournee.tauxRemplissage.toLocaleString(locale, { maximumFractionDigits: 1 })} % ({tournee.quantiteTotale} / {tournee.capacite})
            </p>
          </div>

          <div className="rounded-md border border-line bg-surface p-4 print:border-0 print:p-0 print:rounded-none">
            <h2 className="mb-4 text-heading font-semibold text-fg print:hidden">
              {t.stops}
            </h2>
            <div className="overflow-x-auto">
              <Table inset>
                <thead>
                  <tr>
                    <Th>{t.order}</Th>
                    <Th>{t.customer}</Th>
                    <Th>{t.city}</Th>
                    <Th align="end">{t.qty}</Th>
                  </tr>
                </thead>
                <tbody>
                  {tournee.lines.map((ligne) => (
                    <tr key={ligne.id} className="break-inside-avoid">
                      <Td className="text-fg-muted print:text-black">{ligne.ordre}</Td>
                      <Td className="text-fg-secondary print:text-black whitespace-nowrap">
                        <span className="inline-flex items-center gap-2">
                          <Truck className="h-3.5 w-3.5 text-accent-text print:hidden" />
                          {ligne.customerNom}
                        </span>
                      </Td>
                      <Td className="text-fg-muted print:text-black whitespace-nowrap">
                        {ligne.ville}
                      </Td>
                      <Td className="text-end font-medium text-fg print:text-black">
                        {ligne.quantite ?? "—"}
                      </Td>
                    </tr>
                  ))}
                  {tournee.lines.length === 0 && (
                    <tr>
                      <Td colSpan={4} className="py-10 text-center text-fg-muted">
                        {t.none}
                      </Td>
                    </tr>
                  )}
                </tbody>
              </Table>
            </div>
          </div>
    </AppLayout>
  );
}
