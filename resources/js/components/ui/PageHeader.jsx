import { cx } from "./cx";

/** PageHeader — the page's single 20px title, a muted description and the primary actions. */
export default function PageHeader({ title, description, actions, className, children }) {
  return (
    <div className={cx("flex flex-wrap items-start justify-between gap-3", className)}>
      <div className="min-w-0">
        <h1 className="text-title font-semibold text-fg">{title}</h1>
        {description && <div className="text-body text-fg-muted">{description}</div>}
        {children}
      </div>
      {actions && <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div>}
    </div>
  );
}
