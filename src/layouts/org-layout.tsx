import { usePage } from "@inertiajs/react";
import { LayoutDashboard } from "lucide-react";
import type { ReactNode } from "react";
import { AppToaster } from "@/components/layout/toaster";
import { PanelShell, type PanelNavItem } from "@/components/layout/panel-shell";
import { Avatar } from "@/components/ui/avatar";
import { routes } from "@/config/site";
import { submit } from "@/lib/api/client";

interface OrgPanel {
  kind: "organization";
  organization: { name: string; type: string; status: "pending" | "active" | "suspended"; role: string; permissions: string[] };
  user: { name: string; email: string };
}

const icon = "h-5 w-5 shrink-0";

const navItems: PanelNavItem[] = [{ href: routes.org, label: "Overview", icon: <LayoutDashboard className={icon} />, exact: true }];

async function logout() {
  try {
    await submit("/logout", "POST");
  } finally {
    window.location.assign(routes.login);
  }
}

export default function OrgLayout({ children }: { children: ReactNode }) {
  const panel = usePage<{ panel: OrgPanel | null }>().props.panel;

  if (!panel || panel.kind !== "organization") return <>{children}</>;

  const { organization, user } = panel;
  const [first = "", ...rest] = user.name.split(" ");

  return (
    <PanelShell
      homeHref={routes.org}
      navItems={navItems}
      account={{
        name: user.name,
        caption: organization.name,
        avatar: <Avatar firstName={first} lastName={rest.join(" ")} src={null} />,
        email: user.email,
        badge: { label: organization.role, tone: "neutral" },
        details: [
          { label: "Organization", value: organization.name },
          { label: "Type", value: organization.type },
        ],
        logout,
      }}
    >
      {children}
      <AppToaster />
    </PanelShell>
  );
}
