import { usePage } from "@inertiajs/react";
import { Banknote, BarChart3, CalendarDays, CreditCard, FlaskConical, Globe, LayoutDashboard, ListChecks, MessageSquareText, MonitorSmartphone, Pill, ReceiptText, Settings, Stethoscope, UsersRound } from "lucide-react";
import { useState, type ReactNode } from "react";
import { myHealthRecords } from "@/components/layout/my-health-records";
import { AppToaster } from "@/components/layout/toaster";
import { PanelShell, type PanelNavItem } from "@/components/layout/panel-shell";
import { OfflineLine } from "@/components/offline/offline-line";
import { useSignOut } from "@/components/offline/use-sign-out";
import { Avatar } from "@/components/ui/avatar";
import { routes } from "@/config/site";
import { submit } from "@/lib/api/client";

export interface OrgPanel {
  kind: "organization";
  organization: { name: string; type: string; status: "pending" | "active" | "suspended"; role: string; permissions: string[]; capabilities: string[] };
  user: { name: string; email: string };
  organizations: { id: number; name: string; current: boolean }[];
}

const icon = "h-5 w-5 shrink-0";

const navItems: (PanelNavItem & { permission?: string; capability?: string })[] = [
  { href: routes.org, label: "Overview", icon: <LayoutDashboard className={icon} />, exact: true },
  { href: routes.orgDoctors, label: "Doctors", icon: <Stethoscope className={icon} /> },
  { href: routes.orgAppointments, label: "Appointments", icon: <CalendarDays className={icon} />, permission: "appointments.view", capability: "appointments" },
  { href: routes.orgBills, label: "Patient bills", icon: <ReceiptText className={icon} />, permission: "bills.manage", capability: "patient_bills" },
  { href: routes.orgDayClosing, label: "Day closing", icon: <Banknote className={icon} />, permission: "bills.report", capability: "patient_bills" },
  { href: routes.orgLab, label: "Lab", icon: <FlaskConical className={icon} />, permission: "lab.manage", capability: "lab" },
  { href: routes.orgSms, label: "SMS", icon: <MessageSquareText className={icon} />, permission: "sms.manage", capability: "sms" },
  { href: routes.orgReports, label: "Reports", icon: <BarChart3 className={icon} />, permission: "reports.view" },
  { href: routes.orgMedicines, label: "Medicines", icon: <Pill className={icon} />, capability: "medicines" },
  { href: routes.orgCatalog, label: "Clinical lists", icon: <ListChecks className={icon} />, capability: "terms" },
  { href: routes.orgPage, label: "Public page", icon: <Globe className={icon} />, section: "Organization", permission: "page.edit", capability: "landing_page" },
  { href: routes.orgBilling, label: "Seats and billing", icon: <CreditCard className={icon} />, section: "Organization", permission: "billing.manage", capability: "seats" },
  { href: routes.orgStaff, label: "Staff", icon: <UsersRound className={icon} />, section: "Organization", permission: "staff.manage" },
  { href: routes.orgDevices, label: "Devices", icon: <MonitorSmartphone className={icon} />, section: "Organization", permission: "staff.manage" },
  { href: routes.orgSettings, label: "Settings", icon: <Settings className={icon} />, section: "Organization", permission: "profile.edit" },
];

async function logout() {
  try {
    await submit("/logout", "POST");
  } finally {
    window.location.assign(routes.login);
  }
}

export default function OrgLayout({ children }: { children: ReactNode }) {
  const panel = usePage<{ panel: OrgPanel | null }>().props.panel;
  const signOut = useSignOut(logout);
  const [offlineOpen, setOfflineOpen] = useState(false);

  if (!panel || panel.kind !== "organization") return <>{children}</>;

  const { organization, user } = panel;
  const { permissions, capabilities } = organization;
  // What a front desk computer can keep. A medicine company has neither.
  const hasDesk = capabilities.includes("appointments") || capabilities.includes("patient_bills");
  const canKeep = (capabilities.includes("appointments") && permissions.includes("appointments.view")) || (capabilities.includes("patient_bills") && permissions.includes("bills.manage"));
  const [first = "", ...rest] = user.name.split(" ");

  return (
    <PanelShell
      homeHref={routes.org}
      navItems={navItems.filter((item) => (!item.permission || permissions.includes(item.permission)) && (!item.capability || capabilities.includes(item.capability)) && (item.href !== routes.orgDevices || hasDesk))}
      account={{
        name: user.name,
        caption: organization.name,
        avatar: <Avatar firstName={first} lastName={rest.join(" ")} src={null} />,
        email: user.email,
        links: [myHealthRecords],
        badge: { label: organization.role, tone: "neutral" },
        details: [
          { label: "Organization", value: organization.name },
          { label: "Type", value: organization.type },
        ],
        onOffline: canKeep ? () => setOfflineOpen(true) : undefined,
        logout: signOut.logout,
      }}
      status={canKeep ? <OfflineLine open={offlineOpen} onOpenChange={setOfflineOpen} isClinic /> : undefined}
    >
      {children}
      {signOut.dialog}
      <AppToaster />
    </PanelShell>
  );
}
