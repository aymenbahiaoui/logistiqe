import { forwardRef } from "react";
import { cx } from "./cx";

/** Inline accent link (panel "see all", table links). `as` renders Inertia's Link. */
const TextLink = forwardRef(function TextLink({ as: Tag = "a", className, children, ...props }, ref) {
  return (
    <Tag
      ref={ref}
      className={cx("inline-flex items-center gap-1 text-meta font-medium text-accent-text hover:underline", className)}
      {...props}
    >
      {children}
    </Tag>
  );
});

export default TextLink;
