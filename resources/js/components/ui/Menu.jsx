import { Menu as HMenu, MenuButton, MenuItem as HMenuItem, MenuItems, MenuSeparator } from "@headlessui/react";
import { Check } from "lucide-react";
import { cx } from "./cx";

/**
 * Menu — Headless UI menu (arrow keys, type-ahead, Escape, focus return).
 *
 *   <Menu trigger={<IconButton aria-label={c.actions}><MoreHorizontal /></IconButton>}>
 *     <MenuItem onClick={edit}>{c.edit}</MenuItem>
 *     <MenuItem tone="danger" onClick={remove}>{c.delete}</MenuItem>
 *   </Menu>
 *
 * The anchor uses logical "end" so the panel opens toward the inside of the
 * page in both LTR and RTL.
 */
export default function Menu({ trigger, anchor = "bottom end", className, children }) {
  return (
    <HMenu>
      <MenuButton as="div" className="inline-flex">
        {trigger}
      </MenuButton>
      <MenuItems
        anchor={anchor}
        transition
        className={cx(
          "z-50 min-w-44 rounded-md border border-line bg-raised p-1 text-body shadow-overlay [--anchor-gap:4px] focus:outline-none",
          "origin-top transition duration-150 ease-out data-[closed]:scale-95 data-[closed]:opacity-0",
          className
        )}
      >
        {children}
      </MenuItems>
    </HMenu>
  );
}

export function MenuItem({ onClick, tone, icon: Icon, disabled, children, as = "button", ...props }) {
  return (
    <HMenuItem disabled={disabled}>
      {({ focus }) => {
        const Tag = as;
        return (
          <Tag
            type={Tag === "button" ? "button" : undefined}
            onClick={onClick}
            className={cx(
              "flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-start",
              tone === "danger" ? "text-danger" : "text-fg",
              focus && "bg-hover",
              disabled && "opacity-50"
            )}
            {...props}
          >
            {Icon && <Icon aria-hidden="true" className="h-4 w-4 shrink-0 text-fg-muted" />}
            {children}
          </Tag>
        );
      }}
    </HMenuItem>
  );
}

/** A menu row that toggles (e.g. a column in the column-visibility menu). */
export function MenuCheckItem({ checked, onChange, children }) {
  return (
    <HMenuItem>
      {({ focus }) => (
        <button
          type="button"
          role="menuitemcheckbox"
          aria-checked={checked}
          onClick={(e) => {
            e.preventDefault();
            onChange(!checked);
          }}
          className={cx("flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-start text-fg", focus && "bg-hover")}
        >
          <span
            aria-hidden="true"
            className={cx(
              "flex h-4 w-4 shrink-0 items-center justify-center rounded-sm border",
              checked ? "border-accent bg-accent text-accent-fg" : "border-line-strong bg-surface"
            )}
          >
            {checked && <Check className="h-3 w-3" />}
          </span>
          {children}
        </button>
      )}
    </HMenuItem>
  );
}

export { MenuSeparator };
