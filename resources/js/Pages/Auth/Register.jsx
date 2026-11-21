import { useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import { User, Building2, Mail, Lock, ArrowRight } from "lucide-react";
import AuthLayout from "../../components/AuthLayout";
import { useSiteT } from "../../i18n/useSiteT";

export default function Register() {
  const t = useSiteT();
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
      <span className="label-caps mb-2 inline-block text-accent-text">
        {r.eyebrow}
      </span>
      <h1 className="text-display font-semibold text-fg">
        {r.title}
      </h1>
      <p className="mt-2 text-body text-fg-muted">{r.subtitle}</p>

      <form onSubmit={handleSubmit} className="mt-8 space-y-5">
        {fields.map(({ key, label, placeholder, icon: Icon, type }) => (
          <div key={key}>
            <label className="block text-meta font-medium text-fg-secondary mb-2">
              {label}
            </label>
            <div className="relative">
              <Icon className="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-fg-muted" />
              <input
                type={type}
                required={key !== "company"}
                value={form.data[key]}
                onChange={update(key)}
                placeholder={placeholder}
                className="h-9 w-full rounded-sm border border-line-strong bg-surface ps-10 pe-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30"
              />
            </div>
            {form.errors[key] && (
              <p className="mt-2 text-meta text-danger">{form.errors[key]}</p>
            )}
          </div>
        ))}

        <label className="flex items-start gap-2 text-body text-fg-muted cursor-pointer select-none">
          <input
            type="checkbox"
            required
            checked={agreed}
            onChange={(e) => setAgreed(e.target.checked)}
            className="mt-1 h-4 w-4 rounded-sm border-line-strong bg-surface text-accent"
          />
          {r.terms}
        </label>

        <button
          type="submit"
          disabled={form.processing}
          className="group w-full inline-flex items-center justify-center gap-2 h-9 rounded-sm bg-accent hover:bg-accent-hover px-4 text-body font-medium text-accent-fg transition-colors disabled:opacity-60"
        >
          {r.submit}
          <ArrowRight aria-hidden="true" className="h-4 w-4 rtl:rotate-180" />
        </button>
      </form>

      <p className="mt-8 text-center text-body text-fg-muted">
        {r.haveAccount}{" "}
        <Link href={route("login")} className="text-accent-text hover:underline font-medium transition-colors">
          {r.signIn}
        </Link>
      </p>
    </AuthLayout>
  );
}
