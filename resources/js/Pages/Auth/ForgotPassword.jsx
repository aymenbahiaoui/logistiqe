import { Link, useForm } from "@inertiajs/react";
import { Mail, ArrowRight, AlertCircle } from "lucide-react";
import AuthLayout from "../../components/AuthLayout";
import { useLanguage } from "../../i18n/LanguageContext";

export default function ForgotPassword({ status }) {
  const { t } = useLanguage();
  const form = useForm({ email: "" });
  const l = t.auth.login;

  const handleSubmit = (e) => {
    e.preventDefault();
    form.post(route("password.email"));
  };

  return (
    <AuthLayout>
      <span className="inline-block text-xs font-semibold tracking-[0.2em] uppercase text-brand-600 dark:text-brand-300 mb-3">
        {l.eyebrow}
      </span>
      <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
        Mot de passe oublié
      </h1>
      <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">
        Indiquez votre adresse email, nous vous enverrons un lien de réinitialisation.
      </p>

      {status && (
        <p className="mt-4 text-sm text-emerald-600 dark:text-emerald-400">{status}</p>
      )}

      <form onSubmit={handleSubmit} className="mt-6 space-y-5">
        <div>
          <label className="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
            {l.emailLabel}
          </label>
          <div className="relative">
            <Mail className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
            <input
              type="email"
              required
              value={form.data.email}
              onChange={(e) => form.setData("email", e.target.value)}
              placeholder={l.emailPlaceholder}
              className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-brand-400/60 transition-colors"
            />
          </div>
        </div>

        {form.errors.email && (
          <p className="flex items-center gap-2 text-sm text-red-600 dark:text-red-400">
            <AlertCircle className="h-4 w-4 shrink-0" />
            {form.errors.email}
          </p>
        )}

        <button
          type="submit"
          disabled={form.processing}
          className="group w-full inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors disabled:opacity-60"
        >
          Envoyer le lien de réinitialisation
          <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
        </button>
      </form>

      <p className="mt-8 text-center text-sm text-slate-500 dark:text-slate-400">
        {l.noAccount}{" "}
        <Link href={route("login")} className="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 font-medium transition-colors">
          {l.createOne}
        </Link>
      </p>
    </AuthLayout>
  );
}
