import { suppliers } from "../../data/dashboardData";
import { toneClasses, toneFor } from "../ui/status";
import { StatusDot } from "../ui/Chip";
import Panel from "../ui/Panel";
import TextLink from "../ui/TextLink";
import { Table, Th, Tr, Td } from "../ui/table/Table";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

// Mock data (audit/known-debt.md A3), shown as found.
export default function SupplierTable() {
  const t = useT(dashboardDict);
  return (
    <Panel
      flush
      title={t.supplierPerf}
      actions={
        <TextLink href="#">
          {t.seeAll} <span className="inline-block rtl:rotate-180">→</span>
        </TextLink>
      }
    >
      <Table>
        <thead>
          <tr>
            <Th title={t.supplier}>{t.supplier}</Th>
            <Th align="end" title={t.deliveryOnTime}>
              {t.delivery}
            </Th>
            <Th align="end" title={t.quality}>
              {t.quality}
            </Th>
            <Th align="end" title={t.globalScore}>
              {t.score}
            </Th>
          </tr>
        </thead>
        <tbody>
          {suppliers.map((s) => {
            const tone = toneFor("supplierLevel", s.level);
            const text = toneClasses(tone).text;
            return (
              <Tr key={s.name}>
                <Td className="whitespace-nowrap">{tr(t, s.name)}</Td>
                <Td numeric className={text}>
                  {s.onTime}%
                </Td>
                <Td numeric className={text}>
                  {s.quality}%
                </Td>
                <Td numeric>
                  <span className={`inline-flex items-center gap-1.5 font-medium ${text}`}>
                    <StatusDot tone={tone} />
                    {s.score}%
                  </span>
                </Td>
              </Tr>
            );
          })}
        </tbody>
      </Table>
    </Panel>
  );
}
