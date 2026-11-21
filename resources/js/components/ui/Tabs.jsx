import { Tab, TabGroup, TabList, TabPanel, TabPanels } from "@headlessui/react";
import { cx } from "./cx";

/**
 * Tabs — Headless UI tab group (arrow keys, Home/End, roving focus, ARIA
 * roles), styled as an underline row.
 *
 *   <Tabs tabs={[{ key: "a", label: t.a, content: <A /> }, ...]} />
 */
export default function Tabs({ tabs, defaultIndex = 0, selectedIndex, onChange, className, listClassName }) {
  return (
    <TabGroup defaultIndex={defaultIndex} selectedIndex={selectedIndex} onChange={onChange} className={className}>
      <TabList className={cx("flex gap-4 overflow-x-auto border-b border-line", listClassName)}>
        {tabs.map((tab) => (
          <Tab
            key={tab.key}
            className={cx(
              "-mb-px inline-flex h-10 shrink-0 items-center gap-2 border-b-2 border-transparent text-body text-fg-secondary transition-colors duration-150",
              "hover:text-fg focus:outline-none data-[focus]:outline-2 data-[focus]:outline-offset-2 data-[focus]:outline-focus",
              "data-[selected]:border-accent data-[selected]:font-medium data-[selected]:text-fg"
            )}
          >
            {tab.label}
            {tab.count !== undefined && <span className="num text-meta text-fg-muted">{tab.count}</span>}
          </Tab>
        ))}
      </TabList>
      <TabPanels className="pt-4">
        {tabs.map((tab) => (
          <TabPanel key={tab.key} className="focus:outline-none">
            {tab.content}
          </TabPanel>
        ))}
      </TabPanels>
    </TabGroup>
  );
}
