import { useCallback, useEffect, useState } from "react";

// Density is one preference for the whole app; column visibility is per table.
const DENSITY_KEY = "table-density";
const hiddenKey = (tableId) => `table-columns:${tableId}`;

function read(key, fallback) {
  try {
    const raw = window.localStorage.getItem(key);
    return raw === null ? fallback : JSON.parse(raw);
  } catch {
    return fallback;
  }
}

function write(key, value) {
  try {
    window.localStorage.setItem(key, JSON.stringify(value));
  } catch {
    // private mode or storage full: the setting just won't persist
  }
}

/** Fires when another table on the page changes the shared density. */
const DENSITY_EVENT = "table-density-change";

/**
 * Per-browser table preferences, stored in localStorage only (no backend):
 *   density  "standard" (40px rows) | "compact" (32px rows), shared by all tables
 *   hidden   ids of the columns the user hid in this table
 */
export function useTableSettings(tableId) {
  const [density, setDensityState] = useState(() => read(DENSITY_KEY, "standard"));
  const [hidden, setHidden] = useState(() => new Set(read(hiddenKey(tableId), [])));

  useEffect(() => {
    const sync = () => setDensityState(read(DENSITY_KEY, "standard"));
    window.addEventListener(DENSITY_EVENT, sync);
    return () => window.removeEventListener(DENSITY_EVENT, sync);
  }, []);

  const setDensity = useCallback((value) => {
    write(DENSITY_KEY, value);
    setDensityState(value);
    window.dispatchEvent(new Event(DENSITY_EVENT));
  }, []);

  const setColumnVisible = useCallback(
    (columnId, visible) => {
      setHidden((prev) => {
        const next = new Set(prev);
        if (visible) next.delete(columnId);
        else next.add(columnId);
        write(hiddenKey(tableId), [...next]);
        return next;
      });
    },
    [tableId]
  );

  return { density, setDensity, hidden, setColumnVisible };
}
