import './index.css';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { LanguageProvider } from './i18n/LanguageContext.jsx';
import { ThemeProvider } from './theme/ThemeContext.jsx';

createInertiaApp({
  resolve: (name) =>
    resolvePageComponent(`./Pages/${name}.jsx`, import.meta.glob('./Pages/**/*.jsx')),
  progress: {
    color: '#2563eb',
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
