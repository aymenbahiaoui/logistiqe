import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from "react";
import { ArrowDown, ArrowUp, ChevronsUpDown, Columns3, MoreHorizontal, Rows3 } from "lucide-react";
import { cx } from "../cx";
import Checkbox from "../Checkbox";
import Skeleton from "../Skeleton";
import Menu, { MenuCheckItem, MenuItem } from "../Menu";
import { toneClasses } from "../status";
import { useTableSettings } from "./useTableSettings";
import { useT } from "../../../i18n/LanguageContext";
import { commonDict } from "../../../i18n/pages/common";

const ROW_HEIGHT = { standard: 40, compact: 32 };
const ROW_CLASS = { standard: "h-10", compact: "h-8" };
const VIRTUAL_THRESHOLD = 100;
const OVERSCAN = 8;
const SKELETON_WIDTHS = ["w-2/3", "w-1/2", "w-3/4", "w-1/3"];

function useIsDesktop() {
  const query = "(min-width: 768px)";
  const [desktop, setDesktop] = useState(() => (typeof window === "undefined" ? true : window.matchMedia(query).matches));
  useEffect(() => {
    const mq = window.matchMedia(query);
    const onChange = (e) => setDesktop(e.matches);
    mq.addEventListener("change", onChange);
    return () => mq.removeEventListener("change", onChange);
  }, []);
  return desktop;
}

/**
 * DataTable — the table system of the authenticated app.
 *
 * Columns (defined by the page, so every header and cell keeps its call site there):
 *   { id, header, cell: (row, index) => node, align?: "start" | "end", numeric?, pin?: true,
 *     hideable? (default true; the pinned column never hides), sortValue?: (row) => value,
 *     className?, headerClassName? }
 *
 * Behaviour: sticky header; pinned identifier column with an edge shadow once
 * scrolled sideways; 40px rows (32px compact, persisted); column show/hide
 * (persisted per table); client-side sort on loaded rows for columns that
 * provide `sortValue`; virtualised rows past 100; stacked record cards below
 * 768px showing every visible column. States: loading skeleton at the exact
 * row height, empty, filtered-empty and error, each with the page's own copy.
 *
 * Optional: `selectable` + `bulkBar(selectedRows, clear)` (the bar replaces
 * the toolbar while rows are selected) and `rowActions(row)` for an overflow
 * menu. Enabled only where a real action exists.
 */
export default function DataTable({
  id,
  columns,
  rows,
  rowKey = (row) => row.id,
  toolbar,
  toolbarEnd,
  loading = false,
  loadingRows = 6,
  emptyState,
  filteredEmptyState,
  isFiltered = false,
  error,
  selectable = false,
  bulkBar,
  rowActions,
  rowTone,
  virtualize = true,
  controls = true,
  className,
}) {
  const c = useT(commonDict);
  const { density, setDensity, hidden, setColumnVisible } = useTableSettings(id);
  const desktop = useIsDesktop();
  const scrollRef = useRef(null);
  const [scrolledX, setScrolledX] = useState(false);
  const [scrollTop, setScrollTop] = useState(0);
  const [viewportHeight, setViewportHeight] = useState(600);
  const [sort, setSort] = useState(null);
  const [selected, setSelected] = useState(() => new Set());

  const visibleColumns = columns.filter((col) => col.pin || col.hideable === false || !hidden.has(col.id));
  const hideableColumns = columns.filter((col) => !col.pin && col.hideable !== false);

  const sortedRows = useMemo(() => {
    if (!sort) return rows;
    const col = columns.find((x) => x.id === sort.id);
    if (!col?.sortValue) return rows;
    const factor = sort.dir === "asc" ? 1 : -1;
    return [...rows].sort((a, b) => {
      const va = col.sortValue(a);
      const vb = col.sortValue(b);
      if (va === vb) return 0;
      if (va === null || va === undefined) return 1;
      if (vb === null || vb === undefined) return -1;
      return (typeof va === "number" && typeof vb === "number" ? va - vb : String(va).localeCompare(String(vb))) * factor;
    });
  }, [rows, sort, columns]);

  const cycleSort = (colId) =>
    setSort((s) => (!s || s.id !== colId ? { id: colId, dir: "asc" } : s.dir === "asc" ? { id: colId, dir: "desc" } : null));

  // Selection
  const keyOf = useCallback((row) => String(rowKey(row)), [rowKey]);
  useEffect(() => {
    // Drop selections whose rows disappeared (filter change, deletion).
    setSelected((prev) => {
      const keys = new Set(rows.map(keyOf));
      const next = new Set([...prev].filter((k) => keys.has(k)));
      return next.size === prev.size ? prev : next;
    });
  }, [rows, keyOf]);
  const toggleRow = (row) =>
    setSelected((prev) => {
      const next = new Set(prev);
      const k = keyOf(row);
      next.has(k) ? next.delete(k) : next.add(k);
      return next;
    });
  const allSelected = rows.length > 0 && selected.size === rows.length;
  const toggleAll = () => setSelected(allSelected ? new Set() : new Set(rows.map(keyOf)));
  const selectedRows = rows.filter((r) => selected.has(keyOf(r)));
  const clearSelection = () => setSelected(new Set());

  // Virtualisation (desktop table only, fixed row height)
  const rowHeight = ROW_HEIGHT[density];
  const windowed = desktop && virtualize && !loading && !error && sortedRows.length > VIRTUAL_THRESHOLD;
  useLayoutEffect(() => {
    const el = scrollRef.current;
    if (!el) return undefined;
    const measure = () => setViewportHeight(el.clientHeight);
    measure();
    const ro = new ResizeObserver(measure);
    ro.observe(el);
    return () => ro.disconnect();
  }, [desktop]);
  const onScroll = (e) => {
    const el = e.currentTarget;
    setScrolledX(Math.abs(el.scrollLeft) > 0);
    if (windowed) setScrollTop(el.scrollTop);
  };
  let start = 0;
  let end = sortedRows.length;
  if (windowed) {
    start = Math.max(0, Math.floor(scrollTop / rowHeight) - OVERSCAN);
    end = Math.min(sortedRows.length, Math.ceil((scrollTop + viewportHeight) / rowHeight) + OVERSCAN);
  }
  const windowRows = sortedRows.slice(start, end);

  const colCount = visibleColumns.length + (selectable ? 1 : 0) + (rowActions ? 1 : 0);
  const showBulk = selectable && selected.size > 0 && bulkBar;
  const empty = !loading && !error && rows.length === 0;

  const actionsMenu = (row) => {
    const items = rowActions?.(row) ?? [];
    if (!items.length) return null;
    return (
      <Menu
        trigger={
          <button
            type="button"
            aria-label={c.rowActions}
            className="flex h-7 w-7 items-center justify-center rounded-sm text-fg-muted transition-colors duration-150 hover:bg-pressed hover:text-fg"
          >
            <MoreHorizontal className="h-4 w-4" />
          </button>
        }
      >
        {items.map((item) => (
          <MenuItem key={item.key} icon={item.icon} tone={item.tone} disabled={item.disabled} onClick={item.onClick}>
            {item.label}
          </MenuItem>
        ))}
      </Menu>
    );
  };

  const toolbarRow =
    toolbar || toolbarEnd || controls || showBulk ? (
      <div className="flex min-h-11 flex-wrap items-center gap-2 border-b border-line-subtle px-4 py-2">
        {showBulk ? (
          <div className="flex flex-1 flex-wrap items-center gap-2">{bulkBar(selectedRows, clearSelection)}</div>
        ) : (
          <>
            <div className="flex min-w-0 flex-1 flex-wrap items-center gap-2">{toolbar}</div>
            {toolbarEnd}
            {controls && (
              <div className="flex items-center gap-1">
                <button
                  type="button"
                  aria-pressed={density === "compact"}
                  aria-label={c.compactView}
                  title={c.compactView}
                  onClick={() => setDensity(density === "compact" ? "standard" : "compact")}
                  className={cx(
                    "flex h-8 w-8 items-center justify-center rounded-sm transition-colors duration-150",
                    density === "compact" ? "bg-accent-subtle text-accent-text" : "text-fg-muted hover:bg-hover hover:text-fg"
                  )}
                >
                  <Rows3 className="h-4 w-4" />
                </button>
                {hideableColumns.length > 0 && (
                  <Menu
                    trigger={
                      <button
                        type="button"
                        aria-label={c.visibleColumns}
                        title={c.visibleColumns}
                        className="flex h-8 w-8 items-center justify-center rounded-sm text-fg-muted transition-colors duration-150 hover:bg-hover hover:text-fg"
                      >
                        <Columns3 className="h-4 w-4" />
                      </button>
                    }
                  >
                    {hideableColumns.map((col) => (
                      <MenuCheckItem key={col.id} checked={!hidden.has(col.id)} onChange={(v) => setColumnVisible(col.id, v)}>
                        {col.header}
                      </MenuCheckItem>
                    ))}
                  </Menu>
                )}
              </div>
            )}
          </>
        )}
      </div>
    ) : null;

  const stateBlock = error ? error : empty ? (isFiltered && filteredEmptyState ? filteredEmptyState : emptyState) : null;

  // ---------------------------------------------------------------- cards
  if (!desktop) {
    const [first, ...rest] = visibleColumns;
    return (
      <div className={className}>
        {toolbarRow}
        {loading ? (
          <ul className="divide-y divide-line-subtle">
            {Array.from({ length: Math.min(loadingRows, 4) }, (_, i) => (
              <li key={i} className="space-y-2 px-4 py-3">
                <Skeleton className="h-4 w-1/2" />
                <Skeleton className="h-3 w-3/4" />
              </li>
            ))}
          </ul>
        ) : stateBlock ? (
          stateBlock
        ) : (
          <ul className="divide-y divide-line-subtle">
            {sortedRows.map((row, i) => {
              const tone = rowTone?.(row);
              return (
                <li key={keyOf(row)} className={cx("space-y-2 px-4 py-3", tone && "border-s-2", tone && toneClasses(tone).edge)}>
                  <div className="flex items-start justify-between gap-3">
                    <div className="flex min-w-0 items-center gap-2 text-body font-medium text-fg">
                      {selectable && <Checkbox checked={selected.has(keyOf(row))} onChange={() => toggleRow(row)} />}
                      {first.cell(row, i)}
                    </div>
                    {rowActions && actionsMenu(row)}
                  </div>
                  {rest.length > 0 && (
                    <dl className="grid grid-cols-2 gap-x-4 gap-y-2">
                      {rest.map((col) => (
                        <div key={col.id} className="min-w-0">
                          <dt className="label-caps text-fg-muted">{col.header}</dt>
                          <dd className={cx("text-body text-fg", col.numeric && "num")}>{col.cell(row, i)}</dd>
                        </div>
                      ))}
                    </dl>
                  )}
                </li>
              );
            })}
          </ul>
        )}
      </div>
    );
  }

  // ---------------------------------------------------------------- table
  const cellPad = "px-3";
  const pinnedCell = (isHeader) =>
    cx("sticky start-0", isHeader ? "z-20 bg-raised" : "z-1 bg-surface group-hover:bg-hover", scrolledX && "shadow-sticky");

  return (
    <div className={className}>
      {toolbarRow}
      <div ref={scrollRef} onScroll={onScroll} className="max-h-table overflow-auto">
        <table className="num w-full border-separate border-spacing-0 text-body">
          <thead>
            <tr>
              {selectable && (
                <th scope="col" className="sticky top-0 z-20 h-8 w-10 border-b border-line bg-raised ps-4 pe-2">
                  <Checkbox
                    checked={allSelected}
                    indeterminate={selected.size > 0 && !allSelected}
                    onChange={toggleAll}
                    disabled={rows.length === 0}
                  />
                </th>
              )}
              {visibleColumns.map((col, idx) => {
                const sorted = sort?.id === col.id ? sort.dir : null;
                const SortIcon = sorted === "asc" ? ArrowUp : sorted === "desc" ? ArrowDown : ChevronsUpDown;
                return (
                  <th
                    key={col.id}
                    scope="col"
                    aria-sort={sorted === "asc" ? "ascending" : sorted === "desc" ? "descending" : undefined}
                    className={cx(
                      "sticky top-0 z-10 h-8 whitespace-nowrap border-b border-line bg-raised label-caps text-fg-muted",
                      cellPad,
                      idx === 0 && !selectable && "ps-4",
                      (col.align === "end" || col.numeric) ? "text-end" : "text-start",
                      col.pin && pinnedCell(true),
                      col.headerClassName
                    )}
                  >
                    {col.sortValue ? (
                      <button
                        type="button"
                        onClick={() => cycleSort(col.id)}
                        className={cx(
                          "inline-flex items-center gap-1 rounded-sm uppercase hover:text-fg",
                          (col.align === "end" || col.numeric) && "flex-row-reverse"
                        )}
                      >
                        {col.header}
                        <SortIcon aria-hidden="true" className={cx("h-3 w-3", !sorted && "opacity-50")} />
                      </button>
                    ) : (
                      col.header
                    )}
                  </th>
                );
              })}
              {rowActions && <th scope="col" className="sticky top-0 z-10 h-8 w-12 border-b border-line bg-raised pe-4" />}
            </tr>
          </thead>
          <tbody>
            {loading ? (
              Array.from({ length: loadingRows }, (_, r) => (
                <tr key={r} className={ROW_CLASS[density]}>
                  {Array.from({ length: colCount }, (_, i) => (
                    <td key={i} className={cx("border-b border-line-subtle", cellPad)}>
                      <Skeleton className={cx("h-3", SKELETON_WIDTHS[(r + i) % SKELETON_WIDTHS.length])} />
                    </td>
                  ))}
                </tr>
              ))
            ) : stateBlock ? (
              <tr>
                <td colSpan={colCount}>{stateBlock}</td>
              </tr>
            ) : (
              <>
                {windowed && start > 0 && (
                  <tr aria-hidden="true" style={{ height: start * rowHeight }}>
                    <td colSpan={colCount} />
                  </tr>
                )}
                {windowRows.map((row, i) => {
                  const index = start + i;
                  const k = keyOf(row);
                  const isSelected = selected.has(k);
                  const tone = rowTone?.(row);
                  return (
                    <tr
                      key={k}
                      aria-selected={selectable ? isSelected : undefined}
                      className={cx(
                        "group transition-colors duration-150 hover:bg-hover",
                        isSelected && "bg-accent-subtle",
                        windowed && cx(ROW_CLASS[density], "[&>td]:whitespace-nowrap")
                      )}
                    >
                      {selectable && (
                        <td className={cx("border-b border-line-subtle ps-4 pe-2", ROW_CLASS[density])}>
                          <Checkbox checked={isSelected} onChange={() => toggleRow(row)} />
                        </td>
                      )}
                      {visibleColumns.map((col, idx) => (
                        <td
                          key={col.id}
                          className={cx(
                            "border-b border-line-subtle align-middle text-fg",
                            ROW_CLASS[density],
                            cellPad,
                            idx === 0 && !selectable && "ps-4",
                            idx === 0 && "border-s-2",
                            idx === 0 && (tone ? toneClasses(tone).edge : "border-s-transparent"),
                            (col.align === "end" || col.numeric) && "text-end",
                            col.numeric && "num whitespace-nowrap",
                            col.pin && pinnedCell(false),
                            col.className
                          )}
                        >
                          {col.numeric ? <span className="num">{col.cell(row, index)}</span> : col.cell(row, index)}
                        </td>
                      ))}
                      {rowActions && <td className={cx("border-b border-line-subtle pe-4 text-end", ROW_CLASS[density])}>{actionsMenu(row)}</td>}
                    </tr>
                  );
                })}
                {windowed && end < sortedRows.length && (
                  <tr aria-hidden="true" style={{ height: (sortedRows.length - end) * rowHeight }}>
                    <td colSpan={colCount} />
                  </tr>
                )}
              </>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
