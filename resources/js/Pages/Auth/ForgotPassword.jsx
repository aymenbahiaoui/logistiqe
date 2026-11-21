import { Link, useForm } from "@inertiajs/react";
import { Mail, ArrowRight, AlertCircle } from "lucide-react";
import AuthLayout from "../../components/AuthLayout";
import { useSiteT } from "../../i18n/useSiteT";

export default function ForgotPassword({ status }) {
  const t = useSiteT();
  const form = useForm({ email: "" });
  const l = t.auth.login;

  const handleSubmit = (e) => {
    e.preventDefault();
    form.post(route("password.email"));
  };

  return (
    <AuthLayout>
      <span className="label-caps mb-2 inline-block text-accent-text">
        {l.eyebrow}
      </span>
      <h1 className="text-display font-semibold text-fg">
        Mot de passe oublié
      </h1>
      <p className="mt-2 text-body text-fg-muted">
        Indiquez votre adresse email, nous vous enverrons un lien de réinitialisation.
      </p>

      {status && (
        <p className="mt-4 text-body text-success">{status}</p>
      )}

      <form onSubmit={handleSubmit} className="mt-6 space-y-5">
        <div>
          <label className="block text-meta font-medium text-fg-secondary mb-2">
            {l.emailLabel}
          </label>
          <div className="relative">
            <Mail className="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-fg-muted" />
            <input
              type="email"
              required
              value={form.data.email}
              onChange={(e) => form.setData("email", e.target.value)}
              placeholder={l.emailPlaceholder}
              className="h-9 w-full rounded-sm border border-line-strong bg-surface ps-10 pe-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30"
            />
          </div>
        </div>

        {form.errors.email && (
          <p className="flex items-center gap-2 text-body text-danger">
            <AlertCircle className="h-4 w-4 shrink-0" />
            {form.errors.email}
          </p>
        )}

        <button
          type="submit"
          disabled={form.processing}
          className="group w-full inline-flex items-center justify-center gap-2 h-9 rounded-sm bg-accent hover:bg-accent-hover px-4 text-body font-medium text-accent-fg transition-colors disabled:opacity-60"
        >
          Envoyer le lien de réinitialisation
          <ArrowRight aria-hidden="true" className="h-4 w-4 rtl:rotate-180" />
        </button>
      </form>

      <p className="mt-8 text-center text-body text-fg-muted">
        {l.noAccount}{" "}
        <Link href={route("login")} className="text-accent-text hover:underline font-medium transition-colors">
          {l.createOne}
        </Link>
      </p>
    </AuthLayout>
  );
}
