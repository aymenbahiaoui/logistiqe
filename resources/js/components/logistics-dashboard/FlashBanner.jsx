import { useMemo } from "react";
import { usePage } from "@inertiajs/react";
import { Toaster } from "../ui/Toast";
import { useT } from "../../i18n/LanguageContext";
import { commonDict } from "../../i18n/pages/common";

/**
 * Reads the shared `flash.success` / `flash.error` Inertia props (wired in
 * App\Http\Middleware\HandleInertiaRequests) and shows them as toasts in the
 * bottom-end corner: success dismisses itself after 4s, an error stays until
 * dismissed (components/ui/Toast.jsx). Pages keep rendering <FlashBanner />
 * where they did; it no longer takes space in the page flow.
 */
export default function FlashBanner() {
  const { flash } = usePage().props;
  const c = useT(commonDict);

  // A fresh `flash` object arrives with every Inertia response, so the same
  // message sent twice is shown twice.
  const messages = useMemo(() => {
    const list = [];
    if (flash?.success) list.push({ id: `s-${Date.now()}`, tone: "success", message: flash.success });
    if (flash?.error) list.push({ id: `e-${Date.now()}`, tone: "danger", message: flash.error });
    return list;
  }, [flash]);

  return <Toaster messages={messages} dismissLabel={c.dismiss} />;
}
