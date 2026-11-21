import { cx } from "./cx";

/**
 * EmptyState — why the area is empty and, when there is one, what to do next.
 * All copy comes from the caller (existing dictionary strings only).
 */
export default function EmptyState({ icon: Icon, title, children, action, className }) {
  return (
    <div className={cx("flex flex-col items-center justify-center gap-2 px-4 py-10 text-center", className)}>
      {Icon && <Icon aria-hidden="true" className="h-5 w-5 text-fg-muted" />}
      {title && <p className="text-body font-medium text-fg">{title}</p>}
      {children && <div className="max-w-md text-body text-fg-muted">{children}</div>}
      {action && <div className="mt-2">{action}</div>}
    </div>
  );
}
