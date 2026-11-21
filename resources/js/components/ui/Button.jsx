import { forwardRef } from "react";
import { cx } from "./cx";

const VARIANTS = {
  primary: "bg-accent text-accent-fg hover:bg-accent-hover border border-transparent",
  secondary: "bg-surface text-fg border border-line-strong hover:bg-hover",
  ghost: "bg-transparent text-fg-secondary border border-transparent hover:bg-hover hover:text-fg",
  danger: "bg-surface text-danger border border-danger-line hover:bg-danger-subtle",
};

const SIZES = {
  xs: "h-7 px-3 gap-1 text-meta", // 28px, inline row action inside a 32/40px table row
  sm: "h-8 px-3 gap-2 text-body", // 32px, dense toolbars
  md: "h-9 px-4 gap-2 text-body", // 36px, default
};

const ICON_SIZES = { sm: "h-8 w-8", md: "h-9 w-9" };

const BASE =
  "inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-sm font-medium transition-colors duration-150 disabled:pointer-events-none disabled:opacity-50";

/**
 * The Button look as a class string, for elements that cannot be the Button
 * component (e.g. a page-local `primaryButtonClass` used on <button> and
 * <Link> alike). Same classes as <Button variant size>.
 */
export function buttonClass(variant = "secondary", size = "sm") {
  return cx(BASE, VARIANTS[variant], SIZES[size]);
}

/**
 * Button — the only button style in the authenticated app.
 * `as` renders another element (e.g. Inertia's Link) with the same styles.
 */
const Button = forwardRef(function Button(
  { as: Tag = "button", variant = "secondary", size = "md", className, type, children, ...props },
  ref
) {
  return (
    <Tag
      ref={ref}
      type={Tag === "button" ? type ?? "button" : type}
      className={cx(buttonClass(variant, size), className)}
      {...props}
    >
      {children}
    </Tag>
  );
});

/**
 * Icon-only button. `aria-label` is required: it is the button's only name.
 */
export const IconButton = forwardRef(function IconButton(
  { as: Tag = "button", variant = "ghost", size = "md", className, type, children, ...props },
  ref
) {
  return (
    <Tag
      ref={ref}
      type={Tag === "button" ? type ?? "button" : type}
      className={cx(
        "inline-flex shrink-0 items-center justify-center rounded-sm transition-colors duration-150",
        "disabled:pointer-events-none disabled:opacity-50",
        VARIANTS[variant],
        ICON_SIZES[size],
        className
      )}
      {...props}
    >
      {children}
    </Tag>
  );
});

/**
 * Accessible name + native tooltip from one value, for icon-only buttons:
 *   <IconButton {...labelProps(c.edit)}><Pencil /></IconButton>
 */
export function labelProps(text) {
  return { "aria-label": text, title: text };
}

export default Button;
