import { forwardRef, useId } from "react";
import { AlertCircle } from "lucide-react";
import { cx } from "./cx";

/** Shared control surface for inputs, selects and textareas. */
export const controlClass = cx(
  "w-full rounded-sm border border-line-strong bg-surface text-body text-fg",
  "placeholder:text-fg-muted transition-colors duration-150",
  "focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30",
  "disabled:cursor-not-allowed disabled:bg-raised disabled:text-fg-muted",
  "aria-[invalid=true]:border-danger"
);

// py-0: the forms plugin's 8px vertical padding would clip text inside a fixed height.
export const CONTROL_SIZES = {
  sm: "h-8 px-3 py-0", // 32px compact (toolbars, tables)
  md: "h-9 px-3 py-0", // 36px default (forms)
};

const Input = forwardRef(function Input({ size = "md", className, invalid, ...props }, ref) {
  return (
    <input
      ref={ref}
      aria-invalid={invalid || undefined}
      className={cx(controlClass, CONTROL_SIZES[size], className)}
      {...props}
    />
  );
});

export const Textarea = forwardRef(function Textarea({ className, invalid, rows = 3, ...props }, ref) {
  return (
    <textarea
      ref={ref}
      rows={rows}
      aria-invalid={invalid || undefined}
      className={cx(controlClass, "px-3 py-2", className)}
      {...props}
    />
  );
});

/**
 * Field — label above the control, helper text below, and the error text
 * replacing the helper (danger token + icon). The control is passed as a
 * render function so it receives the ids it must carry:
 *
 *   <Field label={t.name} required error={form.errors.nom}>
 *     {(ids) => <Input {...ids} value=... />}
 *   </Field>
 */
export function Field({ label, required, helper, error, className, children }) {
  const id = useId();
  const messageId = `${id}-message`;
  const ids = {
    id,
    "aria-describedby": helper || error ? messageId : undefined,
    invalid: Boolean(error),
    "aria-required": required || undefined,
  };
  return (
    <div className={cx("flex flex-col gap-1", className)}>
      {label && (
        <label
          htmlFor={id}
          className={cx("text-body font-medium text-fg", required && "after:ms-1 after:text-danger after:content-['*']")}
        >
          {label}
        </label>
      )}
      {typeof children === "function" ? children(ids) : children}
      {error ? (
        <p id={messageId} className="flex items-center gap-1 text-meta text-danger">
          <AlertCircle className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
          {error}
        </p>
      ) : helper ? (
        <p id={messageId} className="text-meta text-fg-muted">
          {helper}
        </p>
      ) : null}
    </div>
  );
}

/** Inline field error for dense inline forms (table rows, toolbars). */
export function FieldError({ children, className }) {
  if (!children) return null;
  return (
    <p className={cx("mt-1 flex items-center gap-1 text-meta text-danger", className)}>
      <AlertCircle className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
      {children}
    </p>
  );
}

export default Input;
