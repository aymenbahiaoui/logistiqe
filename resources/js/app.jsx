import './index.css';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { LanguageProvider } from './i18n/LanguageContext.jsx';
import { ThemeProvider } from './theme/ThemeContext.jsx';
import SupportSessionBanner from './components/SupportSessionBanner.jsx';

createInertiaApp({
  resolve: async (name) => {
    const page = await resolvePageComponent(`./Pages/${name}.jsx`, import.meta.glob('./Pages/**/*.jsx'));
    // Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
    // wraps every resolved page with the permanent support-session banner
    // here, once, rather than touching any individual Page component's
    // JSX (see SupportSessionBanner.jsx's own docblock).
    const ResolvedPage = page.default;
    const WrappedPage = (props) => (
      <>
        <SupportSessionBanner />
        <ResolvedPage {...props} />
      </>
    );
    return { ...page, default: WrappedPage };
  },
  progress: {
    // Accent token (index.css); NProgress injects this into a CSS rule.
    color: 'var(--accent)',
    showSpinner: true,
  },
  setup({ el, App, props }) {
    createRoot(el).render(
      <ThemeProvider>
        <LanguageProvider>
          <App {...props} />
        </LanguageProvider>
      </ThemeProvider>
    );
  },
});
