import { useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import { User, Building2, Mail, Lock, ArrowRight } from "lucide-react";
import AuthLayout from "../../components/AuthLayout";
import { useLanguage } from "../../i18n/LanguageContext";

export default function Register() {
  const { t } = useLanguage();
  const form = useForm({ name: "", company: "", email: "", password: "" });
  const [agreed, setAgreed] = useState(false);

  const update = (key) => (e) => form.setData(key, e.target.value);

  const handleSubmit = (e) => {
    e.preventDefault();
    form.post(route("register"), {
      onFinish: () => form.reset("password"),
    });
  };

  const r = t.auth.register;

  const fields = [
    { key: "name", label: r.nameLabel, placeholder: r.namePlaceholder, icon: User, type: "text" },
    { key: "company", label: r.companyLabel, placeholder: r.companyPlaceholder, icon: Building2, type: "text" },
    { key: "email", label: r.emailLabel, placeholder: r.emailPlaceholder, icon: Mail, type: "email" },
    { key: "password", label: r.passwordLabel, placeholder: r.passwordPlaceholder, icon: Lock, type: "password" },
  ];

  return (
    <AuthLayout>
      <span className="inline-block text-xs font-semibold tracking-[0.2em] uppercase text-brand-600 dark:text-brand-300 mb-3">
        {r.eyebrow}
      </span>
      <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
        {r.title}
      </h1>
      <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">{r.subtitle}</p>

      <form onSubmit={handleSubmit} className="mt-8 space-y-5">
        {fields.map(({ key, label, placeholder, icon: Icon, type }) => (
          <div key={key}>
            <label className="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
              {label}
            </label>
            <div className="relative">
              <Icon className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
              <input
                type={type}
                required={key !== "company"}
                value={form.data[key]}
                onChange={update(key)}
                placeholder={placeholder}
                className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-brand-400/60 transition-colors"
              />
            </div>
            {form.errors[key] && (
              <p className="mt-1.5 text-xs text-red-600 dark:text-red-400">{form.errors[key]}</p>
            )}
          </div>
        ))}

        <label className="flex items-start gap-2 text-sm text-slate-500 dark:text-slate-400 cursor-pointer select-none">
          <input
            type="checkbox"
            required
            checked={agreed}
            onChange={(e) => setAgreed(e.target.checked)}
            className="mt-0.5 h-4 w-4 rounded border-slate-300 bg-white accent-brand-600 dark:border-white/20 dark:bg-white/5"
          />
          {r.terms}
        </label>

        <button
          type="submit"
          disabled={form.processing}
          className="group w-full inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors disabled:opacity-60"
        >
          {r.submit}
          <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
        </button>
      </form>

      <p className="mt-8 text-center text-sm text-slate-500 dark:text-slate-400">
        {r.haveAccount}{" "}
        <Link href={route("login")} className="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 font-medium transition-colors">
          {r.signIn}
        </Link>
      </p>
    </AuthLayout>
  );
}
