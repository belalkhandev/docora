import { Link, usePage } from "@inertiajs/react";
import { LayoutDashboard, ScrollText, Send, Settings, ShoppingCart, type LucideIcon } from "lucide-react";
import { buttonStyles } from "@/components/ui/button";
import { useSmsPanel, type SmsPaths } from "@/lib/sms-paths";

const items: { key: keyof SmsPaths; label: string; icon: LucideIcon; primary?: boolean }[] = [
  { key: "overview", label: "Overview", icon: LayoutDashboard },
  { key: "logs", label: "SMS log", icon: ScrollText },
  { key: "buy", label: "Buy SMS", icon: ShoppingCart },
  { key: "settings", label: "Settings", icon: Settings },
  { key: "send", label: "Send SMS", icon: Send, primary: true },
];

export function SmsMenu() {
  const path = usePage().url.split("?")[0];
  const { paths } = useSmsPanel();

  return (
    <>
      {items
        .filter((item) => paths[item.key] !== path)
        .map(({ key, label, icon: Icon, primary }) => (
          <Link key={key} href={paths[key]} aria-label={label} className={buttonStyles({ variant: primary ? "primary" : "secondary" })}>
            <Icon className="h-4 w-4" />
            <span className="hidden sm:inline">{label}</span>
          </Link>
        ))}
    </>
  );
}
