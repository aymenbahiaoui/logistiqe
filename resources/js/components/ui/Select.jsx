import { forwardRef } from "react";
import { ChevronDown } from "lucide-react";
import { cx } from "./cx";
import { CONTROL_SIZES, controlClass } from "./Input";

/**
 * Native <select>, restyled. Native keeps keyboard, screen-reader and mobile
 * pickers for free. The chevron is positioned with logical properties so it
 * sits at the end in both LTR and RTL; `bg-none` removes the forms plugin's
 * physically-positioned background chevron.
 */
const Select = forwardRef(function Select({ size = "md", className, wrapperClassName, invalid, children, ...props }, ref) {
  return (
    <div className={cx("relative", wrapperClassName)}>
      <select
        ref={ref}
        aria-invalid={invalid || undefined}
        className={cx(controlClass, CONTROL_SIZES[size], "appearance-none bg-none pe-8", className)}
        {...props}
      >
        {children}
      </select>
      <ChevronDown
        aria-hidden="true"
        className="pointer-events-none absolute end-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-fg-muted"
      />
    </div>
  );
});

export default Select;
