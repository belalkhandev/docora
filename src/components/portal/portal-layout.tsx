import { Head, Link, router, usePage } from "@inertiajs/react";
import { ArrowRight, CalendarDays, FileText, FlaskConical, House, LogOut, Phone, ReceiptText, Stethoscope, type LucideIcon } from "lucide-react";
import type { ReactNode } from "react";
import { dateParts } from "@/lib/portal";
import { cn } from "@/lib/utils";

type Section = "home" | "prescriptions" | "reports" | "bills" | "appointments";

const items: { key: Section; label: string; hint: string; short?: string; href: string; icon: LucideIcon }[] = [
  { key: "home", label: "Overview", hint: "Your health at a glance", href: "/patient", icon: House },
  { key: "prescriptions", label: "Prescriptions", hint: "From your doctors", href: "/patient/prescriptions", icon: FileText },
  { key: "reports", label: "Reports", hint: "Lab test results", href: "/patient/reports", icon: FlaskConical },
  { key: "bills", label: "Bills", hint: "What you paid and owe", href: "/patient/bills", icon: ReceiptText },
  { key: "appointments", label: "Appointments", short: "Visits", hint: "Visits and serials", href: "/patient/appointments", icon: CalendarDays },
];

interface PortalLayoutProps {
  title: string;
  phone?: string;
  active?: Section;
  children: ReactNode;
}

const initials = (name: string) =>
  name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join("") || "P";

export function PortalLayout({ title, phone, active, children }: PortalLayoutProps) {
  const { account, routes } = usePage<{ account?: { name: string; phone: string }; routes?: { doctors?: string } }>().props;
  const name = account?.name ?? "";

  return (
    <div className="pb-24 text-slate-900 lg:pb-0">
      <Head title={`${title} · Patient`} />
      {phone ? (
        <div className="relative overflow-hidden bg-brand-900 print:hidden">
          <span className="pointer-events-none absolute -right-24 -top-32 h-80 w-80 rounded-full bg-white/5" aria-hidden />
          <span className="pointer-events-none absolute -bottom-40 right-40 h-72 w-72 rounded-full bg-white/[0.04]" aria-hidden />
          <div className="relative mx-auto flex max-w-site items-center justify-between gap-4 px-4 py-7 sm:px-6 md:py-10 lg:px-8">
            <div className="flex min-w-0 items-center gap-4">
              <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-xl font-semibold text-white ring-1 ring-white/20 md:h-16 md:w-16">
                {initials(name)}
              </span>
              <div className="min-w-0">
                <p className="truncate text-xl font-semibold leading-tight text-white md:text-2xl">{name || "Patient"}</p>
                <p className="mt-1 flex items-center gap-1.5 text-sm text-brand-200">
                  <Phone className="h-3.5 w-3.5 shrink-0" aria-hidden />
                  {phone}
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => router.post("/patient/logout")}
              className="inline-flex h-10 shrink-0 items-center gap-2 rounded-full border border-white/20 px-3 text-sm font-medium text-white transition-colors hover:bg-white/10 sm:px-4"
            >
              <LogOut className="h-4 w-4" aria-hidden />
              <span className="hidden sm:inline">Log out</span>
              <span className="sr-only sm:hidden">Log out</span>
            </button>
          </div>
        </div>
      ) : null}

      <div className="mx-auto grid max-w-site gap-8 px-4 pb-16 pt-8 sm:px-6 md:pb-20 md:pt-10 lg:grid-cols-[19rem_minmax(0,1fr)] lg:px-8">
        {phone ? (
          <aside className="hidden print:hidden lg:block">
            <div className="sticky top-28 space-y-4">
              <nav aria-label="Patient" className={cn(cardClass, "p-2")}>
                {items.map((item) => {
                  const on = active === item.key;

                  return (
                    <Link
                      key={item.key}
                      href={item.href}
                      aria-current={on ? "page" : undefined}
                      className={cn("flex items-center gap-3 rounded-xl px-3 py-2.5 transition-colors", on ? "bg-brand-50" : "hover:bg-slate-50")}
                    >
                      <span className={cn("flex h-9 w-9 shrink-0 items-center justify-center rounded-lg", on ? "bg-brand-600 text-white" : "bg-slate-100 text-slate-500")}>
                        <item.icon className="h-[18px] w-[18px]" aria-hidden />
                      </span>
                      <span className="min-w-0">
                        <span className={cn("block text-sm font-medium", on ? "text-brand-700" : "text-slate-800")}>{item.label}</span>
                        <span className="block truncate text-xs text-slate-500">{item.hint}</span>
                      </span>
                    </Link>
                  );
                })}
              </nav>
              {routes?.doctors ? (
                <div className="rounded-2xl bg-brand-50 p-5">
                  <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-brand-700 shadow-sm">
                    <Stethoscope className="h-5 w-5" aria-hidden />
                  </span>
                  <p className="mt-4 font-semibold">Need to see a doctor?</p>
                  <p className="mt-1 text-sm text-slate-600">Find a specialist near you and book a serial.</p>
                  <a href={routes.doctors} className="mt-4 inline-flex h-10 items-center gap-1.5 rounded-full bg-brand-600 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-700">
                    Find doctors
                    <ArrowRight className="h-4 w-4" aria-hidden />
                  </a>
                </div>
              ) : null}
            </div>
          </aside>
        ) : null}
        <div className="min-w-0">{children}</div>
      </div>

      {phone ? (
        <nav aria-label="Patient" className="fixed inset-x-0 bottom-0 z-30 flex border-t border-slate-200 bg-white/95 px-1 pb-2.5 pt-2 backdrop-blur lg:hidden print:hidden">
          {items.map((item) => (
            <Link
              key={item.key}
              href={item.href}
              aria-current={active === item.key ? "page" : undefined}
              className={cn("flex min-w-0 flex-1 flex-col items-center justify-center gap-1 rounded-xl py-1 text-[11px] font-medium", active === item.key ? "text-brand-700" : "text-slate-500")}
            >
              <span className={cn("flex h-8 w-14 items-center justify-center rounded-full transition-colors", active === item.key && "bg-brand-50")}>
                <item.icon className="h-5 w-5" aria-hidden />
              </span>
              {item.short ?? item.label}
            </Link>
          ))}
        </nav>
      ) : null}
    </div>
  );
}

export interface PortalPerson {
  id: number;
  name: string;
  is_child: boolean;
}

export function PageHeader({ title, description, children }: { title: ReactNode; description?: ReactNode; children?: ReactNode }) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
      <div className="min-w-0">
        <h1 className="text-2xl font-semibold leading-tight md:text-3xl">{title}</h1>
        {description ? <p className="mt-2 text-[15px] text-slate-600">{description}</p> : null}
      </div>
      {children}
    </div>
  );
}

export function PersonTabs({ options, value, onChange }: { options: { key: string; label: string }[]; value: string; onChange: (key: string) => void }) {
  return (
    <div role="tablist" aria-label="Family members" className="-mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0">
      {options.map((option) => (
        <button
          key={option.key}
          type="button"
          role="tab"
          aria-selected={option.key === value}
          onClick={() => onChange(option.key)}
          className={cn(
            "h-10 shrink-0 rounded-full border px-4 text-sm font-medium transition-colors",
            option.key === value ? "border-brand-600 bg-brand-600 text-white" : "border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900",
          )}
        >
          {option.label}
        </button>
      ))}
    </div>
  );
}

export const cardClass = "rounded-2xl border border-slate-200 bg-white shadow-sm shadow-brand-900/5";

export function CardHeader({ icon: Icon, title, meta, action }: { icon: LucideIcon; title: ReactNode; meta?: ReactNode; action?: ReactNode }) {
  return (
    <div className="flex items-start justify-between gap-4">
      <div className="flex min-w-0 items-center gap-3">
        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
          <Icon className="h-5 w-5" aria-hidden />
        </span>
        <div className="min-w-0">
          <h2 className="text-base font-semibold leading-tight">{title}</h2>
          {meta ? <p className="mt-1 truncate text-[13px] text-slate-500">{meta}</p> : null}
        </div>
      </div>
      {action}
    </div>
  );
}

export function DateTile({ value, muted = false }: { value: string; muted?: boolean }) {
  const { day, month } = dateParts(value);

  return (
    <span className={cn("flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl leading-none", muted ? "bg-slate-100 text-slate-700" : "bg-brand-50 text-brand-700")}>
      <span className="text-lg font-semibold">{day}</span>
      <span className="mt-1 text-[11px] font-medium uppercase tracking-wide">{month}</span>
    </span>
  );
}

const statuses: Record<string, { label: string; className: string }> = {
  pending: { label: "Pending", className: "bg-amber-50 text-amber-700 ring-amber-200" },
  confirmed: { label: "Confirmed", className: "bg-brand-50 text-brand-700 ring-brand-200" },
  completed: { label: "Completed", className: "bg-emerald-50 text-emerald-700 ring-emerald-200" },
  cancelled: { label: "Cancelled", className: "bg-rose-50 text-rose-700 ring-rose-200" },
};

export function StatusBadge({ status }: { status: string }) {
  const style = statuses[status];

  return (
    <span className={cn("inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset", style?.className ?? "bg-slate-100 text-slate-600 ring-slate-200")}>
      {style?.label ?? status}
    </span>
  );
}

export function EmptyState({ icon: Icon, title, text, action }: { icon: LucideIcon; title: string; text?: string; action?: ReactNode }) {
  return (
    <div className="flex flex-col items-center px-6 py-12 text-center">
      <span className="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
        <Icon className="h-5 w-5" aria-hidden />
      </span>
      <p className="mt-4 text-[15px] font-medium">{title}</p>
      {text ? <p className="mt-1 max-w-sm text-sm text-slate-500">{text}</p> : null}
      {action ? <div className="mt-5">{action}</div> : null}
    </div>
  );
}

export function relativeDay(days: number): string {
  return days === 0 ? "Today" : days === 1 ? "Tomorrow" : `In ${days} days`;
}
