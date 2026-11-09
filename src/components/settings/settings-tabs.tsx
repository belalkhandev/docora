import { Link, usePage } from "@inertiajs/react";
import { routes } from "@/config/site";
import { cn } from "@/lib/utils";

const tabs = [
  { href: routes.dashboardSettings, label: "General" },
  { href: routes.dashboardDevices, label: "Desktop devices" },
];

export function SettingsTabs() {
  const path = usePage().url.split("?")[0].replace(/\/$/, "");

  return (
    <nav aria-label="Settings sections" className="mb-6 flex gap-1 overflow-x-auto border-b border-slate-200">
      {tabs.map((tab) => {
        const active = path === tab.href;

        return (
          <Link
            key={tab.href}
            href={tab.href}
            aria-current={active ? "page" : undefined}
            className={cn(
              "-mb-px whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition-colors",
              active ? "border-brand-600 text-brand-700" : "border-transparent text-slate-600 hover:text-slate-900",
            )}
          >
            {tab.label}
          </Link>
        );
      })}
    </nav>
  );
}
