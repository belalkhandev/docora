import { usePage } from "@inertiajs/react";
import {
  BadgePercent,
  Bot,
  Building,
  Building2,
  CreditCard,
  FileText,
  Hospital,
  Megaphone,
  MessageSquareText,
  Tags,
  Users,
  CalendarDays,
  ExternalLink,
  FilePenLine,
  LayoutDashboard,
  Settings,
  Star,
  UserRound,
  UsersRound,
} from "lucide-react";
import type { ReactNode } from "react";
import { AppToaster } from "@/components/layout/toaster";
import { PanelShell, type PanelNavItem } from "@/components/layout/panel-shell";
import { Avatar } from "@/components/ui/avatar";
import { routes } from "@/config/site";
import { isPrescriptionSettingsPath } from "@/config/settings-nav";
import { submit } from "@/lib/api/client";
import type { BillingAccess } from "@/types/billing";
import { capitalize } from "@/lib/utils";

interface PanelDoctor {
  slug: string;
  fullName: string;
  firstName: string;
  lastName: string;
  specialty: string;
  email: string;
  phone: string;
  registrationNumber: string;
  status: "draft" | "pending" | "published";
  access?: BillingAccess;
  profilePhotoUrl: string | null;
  chambers: { id: number; name: string; area: string }[];
}

interface Panel {
  kind: "doctor" | "assistant" | "admin" | "organization";
  doctor: PanelDoctor | null;
  assistant: { name: string; email: string } | null;
  pending?: { invoices: number; smsPurchases: number; orgInvoices?: number };
  b2b?: boolean;
  orgInvites?: number;
}

const icon = "h-5 w-5 shrink-0";

const navItems: PanelNavItem[] = [
  { href: routes.dashboard, label: "Dashboard", icon: <LayoutDashboard className={icon} />, exact: true },
  {
    href: routes.rxList,
    label: "Prescriptions",
    icon: <FileText className={icon} />,
    match: (path) => path.startsWith(routes.rxList) && !isPrescriptionSettingsPath(path),
  },
  { href: routes.dashboardAppointments, label: "Appointments", icon: <CalendarDays className={icon} /> },
  { href: routes.dashboardChambers, label: "Chambers", icon: <Building2 className={icon} />, section: "Manage" },
  { href: routes.dashboardAssistants, label: "Assistants", icon: <UsersRound className={icon} />, section: "Manage" },
  { href: routes.dashboardSms, label: "SMS", icon: <MessageSquareText className={icon} />, section: "Manage" },
  { href: routes.dashboardProfile, label: "My profile", icon: <UserRound className={icon} />, section: "Online" },
  { href: routes.dashboardReviews, label: "Reviews", icon: <Star className={icon} />, section: "Online" },
  { href: routes.dashboardBlogs, label: "Articles", icon: <FilePenLine className={icon} />, section: "Online" },
  { href: routes.dashboardOrganizations, label: "Organizations", icon: <Building className={icon} />, section: "Online" },
  { href: routes.dashboardBilling, label: "Billing and plan", icon: <CreditCard className={icon} />, section: "Account" },
  {
    href: routes.dashboardSettings,
    label: "Settings",
    icon: <Settings className={icon} />,
    section: "Account",
    match: (path) => path.startsWith(routes.dashboardSettings) || isPrescriptionSettingsPath(path),
  },
];

const alwaysOpen = new Set([routes.dashboardChambers, routes.dashboardProfile, routes.dashboardBilling, routes.dashboardOrganizations]);

function doctorNav(panel: Panel, access?: BillingAccess): PanelNavItem[] {
  const items = navItems
    .filter((item) => panel.b2b || item.href !== routes.dashboardOrganizations)
    .map((item) => (item.href === routes.dashboardOrganizations ? { ...item, badge: panel.orgInvites || undefined } : item));

  if (!access) return items;
  if (access.stage !== "active") return items.filter((item) => alwaysOpen.has(item.href));

  return items.filter((item) => {
    if (item.href === routes.dashboardAppointments) return access.features.appointments.active;
    if (item.href === routes.rxList) return access.features.prescriptions.active;
    return true;
  });
}

const assistantNav: PanelNavItem[] = [
  { href: routes.dashboardAppointments, label: "Appointments", icon: <CalendarDays className={icon} /> },
];

const adminNav: PanelNavItem[] = [
  { href: routes.admin, label: "Overview", icon: <LayoutDashboard className={icon} />, exact: true },
  { href: routes.adminDoctors, label: "Doctors", icon: <Users className={icon} />, section: "People" },
  { href: routes.adminUsers, label: "Users", icon: <UsersRound className={icon} />, section: "People" },
  { href: routes.adminOrganizations, label: "Organizations", icon: <Building className={icon} />, section: "People" },
  { href: routes.adminInvoices, label: "Invoices", icon: <CreditCard className={icon} />, section: "Billing" },
  { href: routes.adminOrgInvoices, label: "Org invoices", icon: <Building className={icon} />, section: "Billing" },
  { href: routes.adminOrgPricing, label: "Org seat prices", icon: <BadgePercent className={icon} />, section: "Billing" },
  { href: routes.adminPricing, label: "Pricing", icon: <BadgePercent className={icon} />, section: "Billing" },
  { href: routes.adminCampaigns, label: "Campaigns", icon: <Megaphone className={icon} />, section: "Billing" },
  { href: routes.adminSms, label: "SMS", icon: <MessageSquareText className={icon} />, section: "Billing" },
  { href: routes.adminHospitals, label: "Hospitals", icon: <Hospital className={icon} />, section: "Content" },
  { href: routes.adminSpecialties, label: "Specialties", icon: <Tags className={icon} />, section: "Content" },
  { href: routes.adminReviews, label: "Reviews", icon: <Star className={icon} />, section: "Content" },
  { href: routes.adminArticles, label: "Articles", icon: <FileText className={icon} />, section: "Content" },
  { href: routes.adminAi, label: "AI assistant", icon: <Bot className={icon} />, section: "Platform" },
];

const b2bAdmin = new Set<string>([routes.adminOrganizations, routes.adminOrgInvoices, routes.adminOrgPricing]);

async function logout() {
  try {
    await submit("/logout", "POST");
  } finally {
    window.location.assign(routes.login);
  }
}

export default function DashboardLayout({ children }: { children: ReactNode }) {
  const panel = usePage<{ panel: Panel | null }>().props.panel;

  if (!panel || panel.kind === "organization") return <>{children}</>;

  const toaster = <AppToaster />;

  const { doctor, assistant } = panel;

  if (panel.kind === "admin" || !doctor) {
    return (
      <PanelShell
        homeHref={routes.admin}
        navItems={adminNav.filter((item) => panel.b2b || !b2bAdmin.has(item.href)).map((item) => ({ ...item, badge: item.href === routes.adminInvoices ? panel.pending?.invoices : item.href === routes.adminSms ? panel.pending?.smsPurchases : item.href === routes.adminOrgInvoices ? panel.pending?.orgInvoices : undefined }))}
        account={{
          name: "Super Admin",
          caption: "Platform administrator",
          avatar: (
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-brand-600 text-xs font-semibold text-white">
              SA
            </span>
          ),
          details: [{ label: "Role", value: "Administrator" }],
          logout,
        }}
      >
        {children}
        {toaster}
      </PanelShell>
    );
  }

  if (assistant) {
    const [first = "", ...rest] = assistant.name.split(" ");

    return (
      <PanelShell
        homeHref={routes.dashboardAppointments}
        navItems={assistantNav}
        account={{
          name: assistant.name,
          caption: `Assistant · ${doctor.fullName}`,
          avatar: <Avatar firstName={first} lastName={rest.join(" ")} src={null} />,
          email: assistant.email,
          badge: { label: "Assistant", tone: "neutral" },
          details: [{ label: "Doctor", value: doctor.fullName }],
          chambers: doctor.chambers,
          logout,
        }}
      >
        {children}
        {toaster}
      </PanelShell>
    );
  }

  return (
    <PanelShell
      homeHref={routes.dashboard}
      navItems={doctorNav(panel, doctor.access)}
      account={{
        name: doctor.fullName,
        caption: doctor.specialty,
        avatar: <Avatar firstName={doctor.firstName} lastName={doctor.lastName} src={doctor.profilePhotoUrl} className="object-top" />,
        email: doctor.email,
        badge: {
          label: capitalize(doctor.status),
          tone: doctor.status === "published" ? "success" : doctor.status === "pending" ? "warning" : "neutral",
        },
        details: [
          { label: "Phone", value: doctor.phone },
          { label: "BMDC reg.", value: doctor.registrationNumber },
        ],
        links: [
          { href: routes.dashboardProfile, label: "My profile", icon: <UserRound /> },
          ...(doctor.status === "published"
            ? [{ href: routes.doctorProfile(doctor.slug), label: "View public profile", icon: <ExternalLink />, external: true }]
            : []),
        ],
        chambers: doctor.chambers,
        logout,
      }}
    >
      {children}
      {toaster}
    </PanelShell>
  );
}
