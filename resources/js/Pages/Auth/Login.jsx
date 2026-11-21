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
      <span className="inline-block text-xs font-semibold tracking-[0.2em] uppercase text-brand-600 dark:text-brand-300 mb-3">
        {l.eyebrow}
      </span>
      <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
        {l.title}
      </h1>
      <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">{l.subtitle}</p>

      {status && (
        <p className="mt-4 text-sm text-emerald-600 dark:text-emerald-400">{status}</p>
      )}

      {showDemoAccount && (
      <div className="mt-6 rounded-xl border border-brand-200 bg-brand-50 dark:border-brand-500/20 dark:bg-brand-600/10 p-4">
        <p className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-brand-700 dark:text-brand-300">
          <KeyRound className="h-3.5 w-3.5" />
          {l.demoTitle}
        </p>
        <p className="mt-1.5 text-xs text-slate-600 dark:text-slate-400">{l.demoHint}</p>
        <div className="mt-3 space-y-1 font-mono text-xs text-slate-600 dark:text-slate-300">
          <p>
            {l.demoUsername}: <span className="text-slate-900 dark:text-white">{DEMO_ACCOUNT.username}</span>
          </p>
          <p>
            {l.demoPassword}: <span className="text-slate-900 dark:text-white">{DEMO_ACCOUNT.password}</span>
          </p>
        </div>
        <button
          type="button"
          onClick={fillDemo}
          className="mt-3 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors"
        >
          {l.useDemo}
        </button>
      </div>
      )}

      <form onSubmit={handleSubmit} className="mt-6 space-y-5">
        <div>
          <label className="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
            {l.emailLabel}
          </label>
          <div className="relative">
            <Mail className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
            <input
              type="text"
              required
              value={form.data.email}
              onChange={(e) => form.setData("email", e.target.value)}
              placeholder={l.emailPlaceholder}
              className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-brand-400/60 transition-colors"
            />
          </div>
        </div>

        <div>
          <label className="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
            {l.passwordLabel}
          </label>
          <div className="relative">
            <Lock className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
            <input
              type="password"
              required
              value={form.data.password}
              onChange={(e) => form.setData("password", e.target.value)}
              placeholder={l.passwordPlaceholder}
              className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-brand-400/60 transition-colors"
            />
          </div>
        </div>

        {hasError && (
          <p className="flex items-center gap-2 text-sm text-red-600 dark:text-red-400">
            <AlertCircle className="h-4 w-4 shrink-0" />
            {l.invalidCredentials}
          </p>
        )}

        <div className="flex items-center justify-between text-sm">
          <label className="flex items-center gap-2 text-slate-500 dark:text-slate-400 cursor-pointer select-none">
            <input
              type="checkbox"
              checked={form.data.remember}
              onChange={(e) => form.setData("remember", e.target.checked)}
              className="h-4 w-4 rounded border-slate-300 bg-white accent-brand-600 dark:border-white/20 dark:bg-white/5"
            />
            {l.remember}
          </label>
          {canResetPassword ? (
            <Link
              href={route("password.request")}
              className="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors"
            >
              {l.forgot}
            </Link>
          ) : (
            <a href="#" className="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors">
              {l.forgot}
            </a>
          )}
        </div>

        <button
          type="submit"
          disabled={form.processing}
          className="group w-full inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors disabled:opacity-60"
        >
          {l.submit}
          <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
        </button>
      </form>

      <p className="mt-8 text-center text-sm text-slate-500 dark:text-slate-400">
        {l.noAccount}{" "}
        <Link href={route("register")} className="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 font-medium transition-colors">
          {l.createOne}
        </Link>
      </p>
    </AuthLayout>
  );
}
