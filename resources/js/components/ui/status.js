/**
 * The single status vocabulary of the product.
 *
 * Every status chip, dot, alert row, KPI delta and chart state reads its tone
 * from here. No page or component may define its own colour map for a status
 * (audit/decisions.md, Phase 3). Five tones, fixed meaning everywhere:
 *
 *   success  normal / delivered / done          e.g. stock_normal, livree, recue
 *   warning  at risk / pending / needs a look   e.g. stock_faible, vigilance
 *   danger   breach / failed / act now          e.g. risque_rupture, dlc_proche
 *   info     in progress / informational       e.g. surstock, rotation_faible, envoyee
 *   neutral  draft / archived / no state        e.g. brouillon, ignoree
 *
 * Tones are drawn with the semantic tokens in resources/js/index.css
 * (text-success, bg-success-subtle, border-success-line, ...).
 */

export const TONES = ["success", "warning", "danger", "info", "neutral"];

/** Status keys sent by the backend, per domain → tone. */
export const STATUS_TONES = {
  // App\Services\Inventory\StockClassifier — Stock, FournisseurDetail
  stock: {
    stock_normal: "success",
    stock_faible: "warning",
    risque_rupture: "danger",
    dlc_proche: "danger",
    surstock: "info",
    rotation_faible: "info",
  },
  // Purchase-order lifecycle — Achats, FournisseurDetail
  purchaseOrder: {
    brouillon: "neutral",
    envoyee: "info",
    confirmee: "info",
    partiellement_recue: "warning",
    recue: "success",
    annulee: "danger",
  },
  // Delivery lines — Livraisons, FeuilleDeRoute
  deliveryLine: {
    en_attente: "neutral",
    livree: "success",
    non_livree: "danger",
    reportee: "warning",
  },
  // Alert level — AlertsJournal
  alertLevel: {
    action_requise: "danger",
    vigilance: "warning",
    normal: "info",
  },
  // Alert status — AlertsJournal
  alertStatus: {
    ouverte: "warning",
    traitee: "success",
    ignoree: "neutral",
  },
  // DLC escalation — Dlc
  dlcEscalation: {
    vente_normale_renforcee: "success",
    promotion: "warning",
    destockage: "danger",
    liquidation: "danger",
  },
  // Supplier performance level — dashboard SupplierTable
  supplierLevel: {
    good: "success",
    warning: "warning",
    critical: "danger",
  },
};

/**
 * Colour names some controllers and the mock data send as `color` (part of
 * their props contract, which the redesign does not change). Mapped once,
 * here: emerald → success, amber → warning, red → danger, blue/cyan → info.
 * violet (no longer a product colour) → info: every place it reaches marks
 * progress or an informational event (purchase order confirmed, alert-feed
 * events, delivery KPI). See audit/decisions.md.
 */
export const COLOR_KEY_TONES = {
  emerald: "success",
  green: "success",
  amber: "warning",
  yellow: "warning",
  red: "danger",
  blue: "info",
  cyan: "info",
  violet: "info",
  slate: "neutral",
  gray: "neutral",
};

/** Tone for a status key; `fallbackKey` is used when the key is unknown. */
export function toneFor(domain, key, fallbackKey) {
  const map = STATUS_TONES[domain] ?? {};
  return map[key] ?? map[fallbackKey] ?? "neutral";
}

export function toneForColor(color) {
  return COLOR_KEY_TONES[color] ?? "neutral";
}

/** Class sets per tone. The only place tone colours are spelled out. */
export const TONE_CLASSES = {
  success: {
    text: "text-success",
    subtle: "bg-success-subtle",
    line: "border-success-line",
    dot: "bg-success",
    chip: "border-success-line bg-success-subtle text-success",
    edge: "border-s-success",
  },
  warning: {
    text: "text-warning",
    subtle: "bg-warning-subtle",
    line: "border-warning-line",
    dot: "bg-warning",
    chip: "border-warning-line bg-warning-subtle text-warning",
    edge: "border-s-warning",
  },
  danger: {
    text: "text-danger",
    subtle: "bg-danger-subtle",
    line: "border-danger-line",
    dot: "bg-danger",
    chip: "border-danger-line bg-danger-subtle text-danger",
    edge: "border-s-danger",
  },
  info: {
    text: "text-info",
    subtle: "bg-info-subtle",
    line: "border-info-line",
    dot: "bg-info",
    chip: "border-info-line bg-info-subtle text-info",
    edge: "border-s-info",
  },
  neutral: {
    text: "text-fg-secondary",
    subtle: "bg-hover",
    line: "border-line",
    dot: "bg-fg-muted",
    chip: "border-line bg-hover text-fg-secondary",
    edge: "border-s-line-strong",
  },
};

export function toneClasses(tone) {
  return TONE_CLASSES[tone] ?? TONE_CLASSES.neutral;
}

/** Full status-chip classes, for an element that is already a <span>. Same look as <StatusChip>. */
export function chipClass(tone) {
  return `inline-flex h-5 max-w-full items-center gap-1.5 whitespace-nowrap rounded-sm border px-1.5 text-label font-medium ${toneClasses(tone).chip}`;
}

/** Subtle background + tone text, for a status icon tile. */
export function iconClass(tone) {
  const t = toneClasses(tone);
  return `${t.subtle} ${t.text}`;
}
