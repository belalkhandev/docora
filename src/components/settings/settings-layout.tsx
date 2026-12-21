import { Link, usePage } from "@inertiajs/react";
import { ChevronDown } from "lucide-react";
import { useEffect, useRef, useState, type ReactNode } from "react";
import DashboardLayout from "@/layouts/dashboard-layout";
import {
  isPrescriptionSettingsPath,
  prescriptionSettingsItems,
  printSettingsTabs,
  printTabFromUrl,
  printTabHref,
  type PrintTab,
  settingsSections,
} from "@/config/settings-nav";
import { routes } from "@/config/site";
import { cn } from "@/lib/utils";
import type { BillingAccess } from "@/types/billing";

const tabClass = (active: boolean) =>
  cn(
    "-mb-px flex items-center gap-1.5 whitespace-nowrap border-b-2 py-3 text-sm transition-colors",
    active
      ? "border-brand-600 font-semibold text-brand-700"
      : "border-transparent font-medium text-slate-600 hover:text-slate-900",
  );

function PrescriptionTab({ path, printTab }: { path: string; printTab: PrintTab }) {
  const [open, setOpen] = useState(false);
  const root = useRef<HTMLDivElement>(null);
  const button = useRef<HTMLButtonElement>(null);
  const active = isPrescriptionSettingsPath(path);
  const current = prescriptionSettingsItems.find((item) => path === item.href || path.startsWith(`${item.href}/`));

  useEffect(() => {
    if (!open) return;

    const close = (event: MouseEvent) => {
      if (!root.current?.contains(event.target as Node)) setOpen(false);
    };
    const escape = (event: KeyboardEvent) => {
      if (event.key !== "Escape") return;
      setOpen(false);
      button.current?.focus();
    };

    window.addEventListener("mousedown", close);
    window.addEventListener("keydown", escape);

    return () => {
      window.removeEventListener("mousedown", close);
      window.removeEventListener("keydown", escape);
    };
  }, [open]);

  return (
    <div ref={root} className="relative">
      <button
        ref={button}
        type="button"
        aria-haspopup="menu"
        aria-expanded={open}
        onClick={() => setOpen((value) => !value)}
        className={tabClass(active)}
      >
        {current ? `Prescription: ${current.label}` : "Prescription"}
        <ChevronDown className={cn("h-4 w-4 shrink-0 transition-transform", open && "rotate-180")} />
      </button>
      {open ? (
        <div
          role="menu"
          aria-label="Prescription settings"
          className="absolute left-0 top-full z-30 mt-1.5 flex w-56 flex-col gap-0.5 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg"
        >
          {prescriptionSettingsItems.map((item) => {
            const selected = item.href === current?.href;
            const isPrint = item.href === routes.rxPrintLayout;

            return (
              <div key={item.href}>
                <Link
                  href={item.href}
                  role="menuitem"
                  aria-current={selected && (!isPrint || printTab === "setup") ? "page" : undefined}
                  onClick={() => setOpen(false)}
                  className={cn(
                    "block rounded-lg px-3 py-2.5 text-sm transition-colors",
                    selected
                      ? "bg-brand-50 font-semibold text-brand-700"
                      : "font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900",
                  )}
                >
                  {item.label}
                </Link>
                {isPrint ? (
                  <div className="ml-3 mt-0.5 border-l border-slate-200 pl-2">
                    {printSettingsTabs.map((tab) => {
                      const active = selected && printTab === tab.key;

                      return (
                        <Link
                          key={tab.key}
                          href={printTabHref(tab.key)}
                          role="menuitem"
                          aria-current={active ? "page" : undefined}
                          onClick={() => setOpen(false)}
                          className={cn(
                            "block rounded-lg px-3 py-2 text-sm transition-colors",
                            active
                              ? "font-semibold text-brand-700"
                              : "text-slate-600 hover:bg-slate-100 hover:text-slate-900",
                          )}
                        >
                          {tab.label}
                        </Link>
                      );
                    })}
                  </div>
                ) : null}
              </div>
            );
          })}
        </div>
      ) : null}
    </div>
  );
}

function SettingsLayout({ children }: { children: ReactNode }) {
  const { url, props } = usePage<{ panel: { doctor: { access?: BillingAccess; smsManagedBy?: string | null } | null } | null }>();
  const path = url.split("?")[0].replace(/\/$/, "");
  const access = props.panel?.doctor?.access;
  const prescriptions = !access || access.features.prescriptions.active;

  return (
    <div className="flex flex-col gap-5">
      <nav aria-label="Settings sections" className="flex flex-wrap gap-x-7 border-b border-slate-200">
        {settingsSections.filter((section) => section.href !== routes.dashboardSmsSettings || !props.panel?.doctor?.smsManagedBy).map((section) => {
          const active = path === section.href;

          return (
            <Link
              key={section.href}
              href={section.href}
              aria-current={active ? "page" : undefined}
              className={tabClass(active)}
            >
              {section.label}
            </Link>
          );
        })}
        {prescriptions ? <PrescriptionTab path={path} printTab={printTabFromUrl(url)} /> : null}
      </nav>
      <div className="min-w-0">{children}</div>
    </div>
  );
}

export const settingsPage = (page: ReactNode) => (
  <DashboardLayout>
    <SettingsLayout>{page}</SettingsLayout>
  </DashboardLayout>
);
