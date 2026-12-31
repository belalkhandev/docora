import Link from "next/link";
import { usePathname } from "next/navigation";
import { routes } from "@/config/site";
import { cn } from "@/lib/utils";

const tabs = [
  { href: routes.orgLabTests, label: "Tests" },
  { href: routes.orgLabPackages, label: "Packages" },
  { href: routes.orgLabAccessories, label: "Accessories" },
  { href: routes.orgLabPrintSettings, label: "Printing" },
];

export function LabSetupTabs() {
  const pathname = usePathname();

  return (
    <div className="mb-5 border-b border-slate-200">
      <nav aria-label="Lab setup" className="flex gap-1 overflow-x-auto overflow-y-hidden">
        {tabs.map((tab) => (
          <Link
            key={tab.href}
            href={tab.href}
            aria-current={pathname === tab.href ? "page" : undefined}
            className={cn("whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition-colors", pathname === tab.href ? "border-brand-600 text-brand-700" : "border-transparent text-slate-600 hover:text-slate-900")}
          >
            {tab.label}
          </Link>
        ))}
      </nav>
    </div>
  );
}
