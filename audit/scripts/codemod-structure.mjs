// Structural pass, run after codemod-tokens.mjs, on pages that still carry
// the pre-redesign layout patterns. Each transform only fires on its exact
// pattern; anything else is left for a manual pass. Text is never touched.
//
//   node audit/scripts/codemod-structure.mjs resources/js/Pages/Achats.jsx [...]
//
//  1. h1 + p header block            -> <PageHeader title description />
//  2. 4-column KpiCard grid          -> <KpiRow count={n}> ... </KpiRow>
//  3. <h2 className="text-body font-semibold ...">  -> 15px section heading
//  4. raw <table>/<th>/<td>          -> <Table inset>/<Th>/<Td> (components/ui/table/Table)
//     header row and row-border classes the primitives now own are removed

import { readFileSync, writeFileSync } from "node:fs";

function addImport(src, line) {
  if (src.includes(line)) return src;
  const idx = src.indexOf("\n", src.search(/^import AppLayout .*$/m));
  return idx > 0 ? src.slice(0, idx + 1) + line + "\n" + src.slice(idx + 1) : line + "\n" + src;
}

for (const file of process.argv.slice(2)) {
  let src = readFileSync(file, "utf8");
  const log = [];

  // 1. Header
  src = src.replace(
    /<div>\s*<h1 className="text-title font-semibold text-fg">(\{[^}]+\})<\/h1>\s*<p className="text-body text-fg-muted">(\{[^}]+\})<\/p>\s*<\/div>/g,
    (m, title, desc) => {
      log.push("header");
      return `<PageHeader title=${title} description=${desc} />`;
    }
  );
  if (log.includes("header")) src = addImport(src, 'import PageHeader from "../components/ui/PageHeader";');

  // 2. KPI grid
  src = src.replace(
    /<div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">(\s*\{(\w+)\.map\(\((\w+)\) => \(\s*<KpiCard key=\{\3\.key\} kpi=\{\3\} \/>\s*\)\)\}\s*)<\/div>/g,
    (m, inner, list) => {
      log.push("kpi");
      return `<KpiRow count={${list}.length}>${inner}</KpiRow>`;
    }
  );
  if (log.includes("kpi")) {
    src = src.replace('import KpiCard from "../components/logistics-dashboard/KpiCard";', 'import KpiCard, { KpiRow } from "../components/logistics-dashboard/KpiCard";');
  }

  // 2b. Page-local control constants -> the primitive looks (Input sm, Button sm)
  const LOOKS = {
    inputClass:
      "h-8 rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30",
    primaryButtonClass:
      "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:pointer-events-none disabled:opacity-50",
    secondaryButtonClass:
      "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:pointer-events-none disabled:opacity-50",
  };
  for (const [name, look] of Object.entries(LOOKS)) {
    const re = new RegExp(`(const ${name} =\\s*\\n?\\s*)"[^"]*"`);
    if (re.test(src)) {
      src = src.replace(re, `$1"${look}"`);
      log.push(name);
    }
  }
  // Textareas sharing inputClass need their height back.
  src = src.replace(/(<textarea[\s\S]*?className=\{`)\$\{inputClass\}/g, "$1${inputClass} h-auto py-2");

  // 2c. Row edit/delete buttons with visible labels -> ghost icon buttons. The
  //     label moves to aria-label + title through labelProps(), one read each.
  const ICONS = { edit: "Pencil", delete: "Trash2" };
  let iconized = false;
  src = src.replace(
    /<button onClick=\{([^{}]*(?:\([^)]*\))?[^{}]*)\}( disabled=\{[^{}]+\})? className=\{secondaryButtonClass\}>\s*\{(\w+)\.(edit|delete)\}\s*<\/button>/g,
    (m, onClick, disabled, dict, key) => {
      iconized = true;
      return `<IconButton size="sm" variant="ghost" onClick={${onClick}}${disabled ?? ""} {...labelProps(${dict}.${key})}${key === "delete" ? ' className="hover:text-danger"' : ""}>\n            <${ICONS[key]} className="h-4 w-4" />\n          </IconButton>`;
    }
  );
  if (iconized) {
    src = addImport(src, 'import { IconButton, labelProps } from "../components/ui/Button";');
    src = src.replace(/import \{([^}]*)\} from "lucide-react";/, (m, names) => {
      const set = new Set(names.split(",").map((s) => s.trim()).filter(Boolean));
      set.add("Pencil");
      set.add("Trash2");
      return `import { ${[...set].join(", ")} } from "lucide-react";`;
    });
    if (!/from "lucide-react"/.test(src)) src = addImport(src, 'import { Pencil, Trash2 } from "lucide-react";');
    log.push("row icon buttons");
  }

  // 2d. Active / inactive badge -> shared chip
  src = src.replace(
    /className=\{`inline-flex rounded-sm px-3 py-1 text-meta font-medium whitespace-nowrap \$\{\s*(\w+)\.actif\s*\?\s*"bg-success-subtle text-success"\s*:\s*"bg-pressed text-fg-secondary"\s*\}`\}/g,
    (m, v) => {
      log.push("actif chip");
      return `className={chipClass(${v}.actif ? "success" : "neutral")}`;
    }
  );
  if (log.includes("actif chip") && !/\bchipClass\b.*from/.test(src)) {
    src = addImport(src, 'import { chipClass } from "../components/ui/status";');
  }

  // 3. Section headings
  src = src.replace(/<h2 className="text-body font-semibold text-fg( mb-\d)?"/g, (m, mb) => {
    log.push("h2");
    return `<h2 className="text-heading font-semibold text-fg${mb ?? ""}"`;
  });

  // 4. Tables
  if (/<table\b/.test(src)) {
    src = src.replace(/<table className="[^"]*">/g, "<Table inset>").replace(/<\/table>/g, "</Table>");
    src = src.replace(/<tr className="(?:text-start )?label-caps text-fg-muted(?: whitespace-nowrap)?">/g, "<tr>");
    src = src.replace(/<th className="([^"]*)"/g, (m, cls) => {
      const align = /\btext-end\b/.test(cls) ? ' align="end"' : "";
      const rest = cls.replace(/\b(pb-\d|font-medium|text-end|text-start|ps-\d)\b/g, "").replace(/\s+/g, " ").trim();
      return `<Th${align}${rest ? ` className="${rest}"` : ""}`;
    });
    // any remaining opening <th ...> (attributes in another order) — keep in step with </Th>
    src = src.replace(/<th(\s|>)/g, "<Th$1").replace(/<\/th>/g, "</Th>");
    src = src.replace(/<td className="([^"]*)"/g, (m, cls) => `<Td className="${cls.replace(/\bpy-[23]\b/g, "").replace(/\s+/g, " ").trim()}"`);
    src = src.replace(/<td className=\{/g, "<Td className={").replace(/<td\b/g, "<Td").replace(/<\/td>/g, "</Td>");
    // Row borders now come from the cells (border-b); hover stays on the row.
    src = src.replace(/(<tr[^>]*className=\{?`?"?[^>]*?)\bborder-t border-line-subtle\s?/g, "$1");
    src = addImport(src, 'import { Table, Th, Td } from "../components/ui/table/Table";');
    log.push("tables");
  }

  writeFileSync(file, src, "utf8");
  console.log(`${file}: ${log.length ? [...new Set(log)].join(", ") : "no pattern"}`);
}
