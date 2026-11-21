import { cx } from "./cx";

/**
 * Skeleton — a placeholder block sized by the caller to the exact footprint of
 * what it stands in for, so nothing moves when the data arrives.
 */
export default function Skeleton({ className, ...props }) {
  return <div aria-hidden="true" className={cx("animate-pulse rounded-sm bg-hover", className)} {...props} />;
}
