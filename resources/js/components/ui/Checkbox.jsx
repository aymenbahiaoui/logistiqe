import { forwardRef, useEffect, useRef } from "react";
import { cx } from "./cx";

/**
 * Native checkbox on the accent token. `indeterminate` is supported for
 * "select all" headers.
 */
const Checkbox = forwardRef(function Checkbox({ className, indeterminate = false, ...props }, ref) {
  const inner = useRef(null);
  useEffect(() => {
    if (inner.current) inner.current.indeterminate = indeterminate;
  }, [indeterminate]);
  return (
    <input
      type="checkbox"
      ref={(node) => {
        inner.current = node;
        if (typeof ref === "function") ref(node);
        else if (ref) ref.current = node;
      }}
      className={cx(
        "h-4 w-4 shrink-0 cursor-pointer rounded-sm border-line-strong bg-surface text-accent",
        "focus:ring-2 focus:ring-focus/30 focus:ring-offset-0",
        "disabled:cursor-not-allowed disabled:opacity-50",
        className
      )}
      {...props}
    />
  );
});

export default Checkbox;
