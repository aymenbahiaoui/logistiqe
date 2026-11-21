import { cx } from "../cx";

/**
 * Light table primitives for small, fixed widgets (dashboard panels, the
 * printable route sheet) where the full DataTable (toolbar, density,
 * column menu) would be noise. Same visual rules: 11px uppercase headers,
 * 1px row borders, hover highlight, right-aligned tabular numbers.
 * Cells pad 12px, with 16px at the row edges to line up with Panel padding.
 */
export function Table({ inset = false, className, children }) {
  // `inset`: the table sits inside a padded panel, so its edge cells drop the 16px edge padding.
  return (
    <div className="overflow-x-auto">
      <table
        className={cx(
          "num w-full border-separate border-spacing-0 text-body",
          inset && "[&_:is(th,td):first-child]:ps-0 [&_:is(th,td):last-child]:pe-0",
          className
        )}
      >
        {children}
      </table>
    </div>
  );
}

export function Th({ align = "start", className, children, ...props }) {
  return (
    <th
      scope="col"
      className={cx(
        "h-8 whitespace-nowrap border-b border-line px-3 first:ps-4 last:pe-4 label-caps text-fg-muted",
        align === "end" ? "text-end" : "text-start",
        className
      )}
      {...props}
    >
      {children}
    </th>
  );
}

export function Tr({ className, children, ...props }) {
  return (
    <tr className={cx("transition-colors duration-150 hover:bg-hover", className)} {...props}>
      {children}
    </tr>
  );
}

export function Td({ align = "start", numeric = false, className, children, ...props }) {
  return (
    <td
      className={cx(
        "h-10 border-b border-line-subtle px-3 first:ps-4 last:pe-4 align-middle text-fg",
        (align === "end" || numeric) && "text-end",
        numeric && "num whitespace-nowrap",
        className
      )}
      {...props}
    >
      {numeric ? <span className="num">{children}</span> : children}
    </td>
  );
}
