import { createInertiaApp } from "@inertiajs/react";
import type { ComponentType, ReactNode } from "react";
import { createRoot } from "react-dom/client";
import { dictionaries } from "@/i18n/dictionaries";
import { isLocale } from "@/i18n/config";
import { I18nProvider } from "@/i18n/provider";
import DashboardLayout from "@/layouts/dashboard-layout";
import OrgLayout from "@/layouts/org-layout";
import { skipCurrentPageClicks } from "@/lib/skip-current-page";

type Page = ComponentType & { layout?: (page: ReactNode) => ReactNode };

const pages = import.meta.glob<{ default: Page }>("./pages/**/*.tsx");

skipCurrentPageClicks();

createInertiaApp({
  progress: false,
  resolve: async (name) => {
    const loader = pages[`./pages/${name}.tsx`];

    if (!loader) {
      throw new Error(`Page not found: ${name}`);
    }

    const page = (await loader()).default;
    page.layout ??= name.startsWith("Portal/")
      ? (node) => node
      : name.startsWith("Org/")
        ? (node) => <OrgLayout>{node}</OrgLayout>
        : (node) => <DashboardLayout>{node}</DashboardLayout>;

    return page;
  },
  setup({ el, App, props }) {
    const raw = (props.initialPage.props as { locale?: string }).locale;
    const locale = isLocale(raw) ? raw : "en";

    createRoot(el).render(
      <I18nProvider locale={locale} t={dictionaries[locale]}>
        <App {...props} />
      </I18nProvider>,
    );
  },
});
