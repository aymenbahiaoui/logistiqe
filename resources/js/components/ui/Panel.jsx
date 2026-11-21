import { cx } from "./cx";

/**
 * Panel — the one container surface: 6px radius, 1px border, no shadow.
 * `title` renders a 15px section heading; `actions` sit at the header's end.
 * `flush` drops the body padding (tables, lists that run edge to edge).
 */
export default function Panel({ title, description, actions, flush = false, as: Tag = "section", className, bodyClassName, children, ...props }) {
  return (
    <Tag className={cx("min-w-0 rounded-md border border-line bg-surface", className)} {...props}>
      {(title || actions) && (
        <header className="flex min-h-12 flex-wrap items-center justify-between gap-3 border-b border-line-subtle px-4 py-3">
          <div className="min-w-0">
            {title && <h2 className="text-heading font-semibold text-fg">{title}</h2>}
            {description && <p className="text-meta text-fg-muted">{description}</p>}
          </div>
          {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </header>
      )}
      <div className={cx(!flush && "p-4", bodyClassName)}>{children}</div>
    </Tag>
  );
}
