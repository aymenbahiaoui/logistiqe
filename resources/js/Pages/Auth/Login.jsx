import { Link, useForm, usePage } from "@inertiajs/react";
import { Mail, Lock, ArrowRight, KeyRound, AlertCircle } from "lucide-react";
import AuthLayout from "../../components/AuthLayout";
import { useSiteT } from "../../i18n/useSiteT";

// Kept only to pre-fill the demo hint block below (visual only) — the form
// itself now authenticates against the real backend via Inertia's useForm.
const DEMO_ACCOUNT = {
  username: "admin@atlas-distribution.ma",
  password: "Demo@2026",
};

export default function Login({ status, canResetPassword }) {
  const t = useSiteT();
  // The demo-account hint is environment-only: hidden in production, and
  // hidden too if the shared `appEnv` prop is ever missing (fail closed).
  const { appEnv } = usePage().props;
  const showDemoAccount = Boolean(appEnv) && appEnv !== "production";
  const form = useForm({
    email: "",
    password: "",
    remember: false,
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    form.post(route("login"), {
      onFinish: () => form.reset("password"),
    });
  };

  const fillDemo = () => {
    form.setData({
      ...form.data,
      email: DEMO_ACCOUNT.username,
      password: DEMO_ACCOUNT.password,
    });
  };

  const l = t.auth.login;
  const hasError = Boolean(form.errors.email || form.errors.password);

  return (
    <AuthLayout>
      <span className="label-caps mb-2 inline-block text-accent-text">
        {l.eyebrow}
      </span>
      <h1 className="text-display font-semibold text-fg">
        {l.title}
      </h1>
      <p className="mt-2 text-body text-fg-muted">{l.subtitle}</p>

      {status && (
        <p className="mt-4 text-body text-success">{status}</p>
      )}

      {showDemoAccount && (
      <div className="mt-6 rounded-md border border-accent bg-accent-subtle p-4">
        <p className="flex items-center gap-2 text-meta font-semibold uppercase text-accent-text">
          <KeyRound className="h-3.5 w-3.5" />
          {l.demoTitle}
        </p>
        <p className="mt-2 text-meta text-fg-secondary">{l.demoHint}</p>
        <div className="mt-3 space-y-1 font-mono text-meta text-fg-secondary">
          <p>
            {l.demoUsername}: <span className="text-fg">{DEMO_ACCOUNT.username}</span>
          </p>
          <p>
            {l.demoPassword}: <span className="text-fg">{DEMO_ACCOUNT.password}</span>
          </p>
        </div>
        <button
          type="button"
          onClick={fillDemo}
          className="mt-3 text-meta font-semibold text-accent-text hover:underline transition-colors"
        >
          {l.useDemo}
        </button>
      </div>
      )}

      <form onSubmit={handleSubmit} className="mt-6 space-y-5">
        <div>
          <label className="block text-meta font-medium text-fg-secondary mb-2">
            {l.emailLabel}
          </label>
          <div className="relative">
            <Mail className="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-fg-muted" />
            <input
              type="text"
              required
              value={form.data.email}
              onChange={(e) => form.setData("email", e.target.value)}
              placeholder={l.emailPlaceholder}
              className="h-9 w-full rounded-sm border border-line-strong bg-surface ps-10 pe-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30"
            />
          </div>
        </div>

        <div>
          <label className="block text-meta font-medium text-fg-secondary mb-2">
            {l.passwordLabel}
          </label>
          <div className="relative">
            <Lock className="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-fg-muted" />
            <input
              type="password"
              required
              value={form.data.password}
              onChange={(e) => form.setData("password", e.target.value)}
              placeholder={l.passwordPlaceholder}
              className="h-9 w-full rounded-sm border border-line-strong bg-surface ps-10 pe-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30"
            />
          </div>
        </div>

        {hasError && (
          <p className="flex items-center gap-2 text-body text-danger">
            <AlertCircle className="h-4 w-4 shrink-0" />
            {l.invalidCredentials}
          </p>
        )}

        <div className="flex items-center justify-between text-body">
          <label className="flex items-center gap-2 text-fg-muted cursor-pointer select-none">
            <input
              type="checkbox"
              checked={form.data.remember}
              onChange={(e) => form.setData("remember", e.target.checked)}
              className="h-4 w-4 rounded-sm border-line-strong bg-surface text-accent"
            />
            {l.remember}
          </label>
          {canResetPassword ? (
            <Link
              href={route("password.request")}
              className="text-accent-text hover:underline transition-colors"
            >
              {l.forgot}
            </Link>
          ) : (
            <a href="#" className="text-accent-text hover:underline transition-colors">
              {l.forgot}
            </a>
          )}
        </div>

        <button
          type="submit"
          disabled={form.processing}
          className="group w-full inline-flex items-center justify-center gap-2 h-9 rounded-sm bg-accent hover:bg-accent-hover px-4 text-body font-medium text-accent-fg transition-colors disabled:opacity-60"
        >
          {l.submit}
          <ArrowRight aria-hidden="true" className="h-4 w-4 rtl:rotate-180" />
        </button>
      </form>

      <p className="mt-8 text-center text-body text-fg-muted">
        {l.noAccount}{" "}
        <Link href={route("register")} className="text-accent-text hover:underline font-medium transition-colors">
          {l.createOne}
        </Link>
      </p>
    </AuthLayout>
  );
}
