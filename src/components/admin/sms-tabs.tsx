import Link from "next/link";
import { usePathname } from "next/navigation";
import { cn } from "@/lib/utils";

const tabs = [
  { href: "/admin/sms", label: "Log" },
  { href: "/admin/sms/purchases", label: "Purchases" },
  { href: "/admin/sms/settings", label: "Pricing" },
];

export function SmsTabs() {
  const pathname = usePathname();

  return (
    <div className="mb-5 border-b border-slate-200">
      <nav
        aria-label="SMS sections"
        className="flex gap-1 overflow-x-auto overflow-y-hidden"
      >
        {tabs.map((tab) => {
          const active = pathname === tab.href;

          return (
            <Link
              key={tab.href}
              href={tab.href}
              aria-current={active ? "page" : undefined}
              className={cn(
                "whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition-colors",
                active
                  ? "border-brand-600 text-brand-700"
                  : "border-transparent text-slate-600 hover:text-slate-900",
              )}
            >
              {tab.label}
            </Link>
          );
        })}
      </nav>
    </div>
  );
}
