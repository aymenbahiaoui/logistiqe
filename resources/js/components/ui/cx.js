/** Joins class names, skipping falsy values. */
export function cx(...parts) {
  return parts.flat().filter(Boolean).join(" ");
}
