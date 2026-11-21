import { cloneElement, useId, useState } from "react";
import { cx } from "./cx";

/**
 * Tooltip — shows on hover and keyboard focus, hides on Escape, and links the
 * trigger to the text with aria-describedby. `side` uses logical sides so the
 * bubble mirrors in RTL. The trigger must be a single focusable element.
 */
export default function Tooltip({ content, side = "end", children, className }) {
  const id = useId();
  const [open, setOpen] = useState(false);
  if (!content) return children;

  const show = () => setOpen(true);
  const hide = () => setOpen(false);
  const position = {
    end: "start-full top-1/2 -translate-y-1/2 ms-2",
    start: "end-full top-1/2 -translate-y-1/2 me-2",
    top: "bottom-full start-1/2 -translate-x-1/2 rtl:translate-x-1/2 mb-2",
    bottom: "top-full start-1/2 -translate-x-1/2 rtl:translate-x-1/2 mt-2",
  }[side];

  return (
    <span className="relative inline-flex" onMouseEnter={show} onMouseLeave={hide}>
      {cloneElement(children, {
        "aria-describedby": open ? id : undefined,
        onFocus: (e) => {
          show();
          children.props.onFocus?.(e);
        },
        onBlur: (e) => {
          hide();
          children.props.onBlur?.(e);
        },
        onKeyDown: (e) => {
          if (e.key === "Escape") hide();
          children.props.onKeyDown?.(e);
        },
      })}
      {open && (
        <span
          role="tooltip"
          id={id}
          className={cx(
            "pointer-events-none absolute z-50 whitespace-nowrap rounded-sm border border-line bg-raised px-2 py-1 text-meta text-fg shadow-overlay",
            position,
            className
          )}
        >
          {content}
        </span>
      )}
    </span>
  );
}
