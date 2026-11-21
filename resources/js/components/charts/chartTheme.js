/**
 * Shared Recharts theme. Plain values only — this module must never import
 * recharts, so pages can use it without pulling the chart library into their
 * chunk (charts stay lazy-loaded; gate.mjs checks it).
 *
 * Colours are CSS variables from resources/js/index.css, so every chart
 * follows the light/dark theme with no re-render. The six categorical series
 * differ in hue *and* lightness (readable in greyscale and under
 * deuteranopia); series are also told apart by legend chips, line dash and
 * the tooltip, never by colour alone.
 */

export const SERIES = [
  "var(--chart-1)",
  "var(--chart-2)",
  "var(--chart-3)",
  "var(--chart-4)",
  "var(--chart-5)",
  "var(--chart-6)",
];

/** Legend swatch classes for the same six series (literal, so Tailwind generates them). */
export const SERIES_BG = ["bg-chart-1", "bg-chart-2", "bg-chart-3", "bg-chart-4", "bg-chart-5", "bg-chart-6"];
export const SERIES_BORDER = [
  "border-chart-1",
  "border-chart-2",
  "border-chart-3",
  "border-chart-4",
  "border-chart-5",
  "border-chart-6",
];

/** Plot height shared by every chart and its skeleton (224px). */
export const PLOT_HEIGHT_CLASS = "h-56";

/** Horizontal gridlines only, on the subtle line token. */
export const gridProps = { vertical: false, stroke: "var(--line-subtle)" };

/** 11px muted axis labels, no tick marks, no axis line. */
export const axisProps = {
  tick: { fontSize: 11, fill: "var(--fg-muted)" },
  tickLine: false,
  axisLine: false,
};

/** Hover guide for line charts and hover band for bar charts. */
export const lineCursor = { stroke: "var(--line-strong)", strokeWidth: 1 };
export const barCursor = { fill: "var(--hover)" };

/** Tooltip panel classes (the value formatting is done by each chart, like its table). */
export const tooltipClass = "rounded-md border border-line bg-raised px-3 py-2 text-meta text-fg shadow-overlay";
