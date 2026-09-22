import { useState } from "react";
import { useForm } from "@inertiajs/react";
import { Plus, X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";

/**
 * "Clients" page — /clients (App\Http\Controllers\CustomerController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/Stock.jsx / AlertsJournal.jsx — the established
 * pattern for every standalone Inertia page in this design system.
 *
 * No existing mock screen covers this entity (see
 * docs/frontend-inventory.md — Produits/Clients were never mocked). Per the
 * CustomerController docblock, the card/table below copies the classes of
 * resources/js/components/logistics-dashboard/pages/SuppliersPage.jsx
 * (closest sibling: a plain card with a title + directory table), and
 * add/edit/delete follow the exact inline-`useForm` convention established
 * by resources/js/Pages/AlertsJournal.jsx / Produits.jsx / Fournisseurs.jsx
 * (toggle-open form, per-field small red error text, the shared
 * `rounded-full bg-brand-600 ...` submit-button family, plain
 * `window.confirm(...)` delete guard).
 *
 * No key in SidebarNav's nav list (see resources/js/data/dashboardData.js)
 * corresponds to "clients", so `active` is left unmatched here (no item
 * highlights) rather than mislabeling this page under an unrelated section —
 * same fallback already used for other entities without a dedicated nav key.
 */
const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

const primaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60";

const secondaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors";

function ChampsClient({ form }) {
  return (
    <>
      <div>
        <input
          value={form.data.nom}
          onChange={(e) => form.setData("nom", e.target.value)}
          placeholder="Nom"
          className={`${inputClass} w-48`}
        />
        {form.errors.nom && <p className="text-[11px] text-red-500 mt-1">{form.errors.nom}</p>}
      </div>
      <div>
        <input
          value={form.data.ville}
          onChange={(e) => form.setData("ville", e.target.value)}
          placeholder="Ville"
          className={`${inputClass} w-32`}
        />
        {form.errors.ville && <p className="text-[11px] text-red-500 mt-1">{form.errors.ville}</p>}
      </div>
      <div>
        <input
          value={form.data.zone}
          onChange={(e) => form.setData("zone", e.target.value)}
          placeholder="Zone"
          className={`${inputClass} w-32`}
        />
        {form.errors.zone && <p className="text-[11px] text-red-500 mt-1">{form.errors.zone}</p>}
      </div>
      <div>
        <input
          value={form.data.adresse}
          onChange={(e) => form.setData("adresse", e.target.value)}
          placeholder="Adresse"
          className={`${inputClass} w-48`}
        />
        {form.errors.adresse && <p className="text-[11px] text-red-500 mt-1">{form.errors.adresse}</p>}
      </div>
      <div>
        <input
          type="number"
          step="0.0000001"
          value={form.data.latitude}
          onChange={(e) => form.setData("latitude", e.target.value)}
          placeholder="Latitude"
          className={`${inputClass} w-28`}
        />
        {form.errors.latitude && <p className="text-[11px] text-red-500 mt-1">{form.errors.latitude}</p>}
      </div>
      <div>
        <input
          type="number"
          step="0.0000001"
          value={form.data.longitude}
          onChange={(e) => form.setData("longitude", e.target.value)}
          placeholder="Longitude"
          className={`${inputClass} w-28`}
        />
        {form.errors.longitude && <p className="text-[11px] text-red-500 mt-1">{form.errors.longitude}</p>}
      </div>
    </>
  );
}

export default function Clients({ clients }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const [ajoutOuvert, setAjoutOuvert] = useState(false);

  const ajoutForm = useForm({
    nom: "",
    ville: "",
    zone: "",
    adresse: "",
    latitude: "",
    longitude: "",
  });

  const soumettreAjout = (e) => {
    e.preventDefault();
    ajoutForm.post(route("clients.store"), {
      preserveScroll: true,
      onSuccess: () => {
        ajoutForm.reset();
        setAjoutOuvert(false);
      },
    });
  };

  return (
    <div className="flex h-screen flex-col bg-slate-50 dark:bg-navy-950">
      <TopBar onMenuClick={() => setMobileNavOpen(true)} />

      <div className="flex flex-1 overflow-hidden">
        <SidebarNav className="hidden lg:flex" />

        {mobileNavOpen && (
          <div className="fixed inset-0 z-50 lg:hidden">
            <div className="absolute inset-0 bg-black/50" onClick={() => setMobileNavOpen(false)} />
            <div className="absolute inset-y-0 left-0">
              <SidebarNav className="!flex h-full" />
            </div>
            <button
              onClick={() => setMobileNavOpen(false)}
              aria-label="Fermer le menu"
              className="absolute top-3 left-[212px] rounded-lg bg-white p-2 text-slate-600 shadow-lg dark:bg-navy-800 dark:text-slate-300"
            >
              <X className="h-4 w-4" />
            </button>
          </div>
        )}

        <main className="flex-1 overflow-y-auto p-4 space-y-4">
          <FlashBanner />

          <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Clients</h1>
              <p className="text-sm text-slate-500 dark:text-slate-400">
                Annuaire des clients de votre entreprise.
              </p>
            </div>
            <button
              onClick={() => setAjoutOuvert((o) => !o)}
              className="inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-4 py-2 text-xs font-semibold text-white transition-colors disabled:opacity-60 shrink-0"
            >
              <Plus className="h-3.5 w-3.5" />
              Ajouter un client
            </button>
          </div>

          {ajoutOuvert && (
            <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-3">Nouveau client</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <ChampsClient form={ajoutForm} />
                <div className="flex gap-2 pt-0.5">
                  <button type="submit" disabled={ajoutForm.processing} className={primaryButtonClass}>
                    Créer
                  </button>
                  <button type="button" onClick={() => setAjoutOuvert(false)} className={secondaryButtonClass}>
                    Annuler
                  </button>
                </div>
              </form>
            </div>
          )}

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Annuaire des clients</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">Client</th>
                    <th className="pb-2 font-medium">Ville</th>
                    <th className="pb-2 font-medium">Zone</th>
                    <th className="pb-2 font-medium">Adresse</th>
                    <th className="pb-2 font-medium text-right">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {clients.map((c) => (
                    <ClientRow key={c.id} client={c} />
                  ))}
                  {clients.length === 0 && (
                    <tr>
                      <td colSpan={5} className="py-10 text-center text-slate-400 dark:text-slate-500">
                        Aucun client pour le moment.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}

function ClientRow({ client }) {
  const [modifierOuvert, setModifierOuvert] = useState(false);

  const editForm = useForm({
    nom: client.nom,
    ville: client.ville,
    zone: client.zone,
    adresse: client.adresse || "",
    latitude: client.latitude ?? "",
    longitude: client.longitude ?? "",
  });

  const deleteForm = useForm({});

  const soumettreModifier = (e) => {
    e.preventDefault();
    editForm.put(route("clients.update", client.id), {
      preserveScroll: true,
      onSuccess: () => setModifierOuvert(false),
    });
  };

  const supprimer = (e) => {
    e.preventDefault();
    if (window.confirm(`Supprimer le client « ${client.nom} » ?`)) {
      deleteForm.delete(route("clients.destroy", client.id), { preserveScroll: true });
    }
  };

  if (modifierOuvert) {
    return (
      <tr className="border-t border-slate-100 dark:border-white/5">
        <td colSpan={5} className="py-3">
          <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
            <ChampsClient form={editForm} />
            <div className="flex gap-2 pt-0.5">
              <button type="submit" disabled={editForm.processing} className={primaryButtonClass}>
                Enregistrer
              </button>
              <button type="button" onClick={() => setModifierOuvert(false)} className={secondaryButtonClass}>
                Annuler
              </button>
            </div>
          </form>
        </td>
      </tr>
    );
  }

  return (
    <tr className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100">
      <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{client.nom}</td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{client.ville}</td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{client.zone}</td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{client.adresse || "—"}</td>
      <td className="py-2.5 text-right">
        <div className="flex justify-end gap-2">
          <button onClick={() => setModifierOuvert(true)} className={secondaryButtonClass}>
            Modifier
          </button>
          <button onClick={supprimer} disabled={deleteForm.processing} className={secondaryButtonClass}>
            Supprimer
          </button>
        </div>
      </td>
    </tr>
  );
}
