import { Link, usePage } from "@inertiajs/react";
import { LayoutDashboard, ScrollText, Send, ShoppingCart, type LucideIcon } from "lucide-react";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";

const items: { href: string; label: string; icon: LucideIcon; primary?: boolean }[] = [
  { href: routes.dashboardSms, label: "Overview", icon: LayoutDashboard },
  { href: routes.dashboardSmsLogs, label: "SMS log", icon: ScrollText },
  { href: routes.dashboardSmsBuy, label: "Buy SMS", icon: ShoppingCart },
  { href: routes.dashboardSmsSend, label: "Send SMS", icon: Send, primary: true },
];

export function SmsMenu() {
  const path = usePage().url.split("?")[0];

  return (
    <>
      {items
        .filter((item) => item.href !== path)
        .map(({ href, label, icon: Icon, primary }) => (
          <Link key={href} href={href} aria-label={label} className={buttonStyles({ variant: primary ? "primary" : "secondary" })}>
            <Icon className="h-4 w-4" />
            <span className="hidden sm:inline">{label}</span>
          </Link>
        ))}
    </>
  );
}
