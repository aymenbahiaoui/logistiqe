import { TrendingUp } from "lucide-react";
import { topProducts } from "../../data/dashboardData";
import { useLanguage, useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";
import Panel from "../ui/Panel";
import TextLink from "../ui/TextLink";
import { Table, Th, Tr, Td } from "../ui/table/Table";

// Mock data (audit/known-debt.md A2), shown as found.
export default function TopProducts() {
  const { locale } = useLanguage();
  const t = useT(dashboardDict);
  return (
    <Panel
      flush
      title={t.topProducts}
      actions={
        <TextLink href="#">
          {t.seeAll} <span className="inline-block rtl:rotate-180">→</span>
        </TextLink>
      }
    >
      <Table>
        <thead>
          <tr>
            <Th className="w-8">#</Th>
            <Th>{t.product}</Th>
            <Th align="end">{t.sales}</Th>
            <Th align="end">{t.evolution}</Th>
          </tr>
        </thead>
        <tbody>
          {topProducts.map((p) => (
            <Tr key={p.sku}>
              <Td numeric className="text-start text-fg-muted">
                {p.rank}
              </Td>
              <Td className="max-w-0">
                <span className="block truncate">
                  <span className="font-mono text-meta text-fg-secondary">{p.sku}</span> – {tr(t, p.name)}
                </span>
              </Td>
              <Td numeric className="font-medium">
                {p.sales.toLocaleString(locale)}
              </Td>
              <Td align="end">
                <span className="num inline-flex items-center gap-1 whitespace-nowrap text-meta font-medium text-success">
                  <TrendingUp aria-hidden="true" className="h-3.5 w-3.5" />
                  {p.change}
                </span>
              </Td>
            </Tr>
          ))}
        </tbody>
      </Table>
    </Panel>
  );
}
