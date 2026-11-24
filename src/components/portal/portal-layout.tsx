import { Head, Link, router } from "@inertiajs/react";
import { CalendarDays, FileText, House } from "lucide-react";
import type { ReactNode } from "react";
import { cn } from "@/lib/utils";

type Section = "home" | "prescriptions" | "appointments";

const items: { key: Section; label: string; href: string; icon: typeof House }[] = [
  { key: "home", label: "Home", href: "/patient", icon: House },
  { key: "prescriptions", label: "Prescriptions", href: "/patient/prescriptions", icon: FileText },
  { key: "appointments", label: "Appointments", href: "/patient/appointments", icon: CalendarDays },
];

interface PortalLayoutProps {
  title: string;
  phone?: string;
  active?: Section;
  children: ReactNode;
}

export function PortalLayout({ title, phone, active, children }: PortalLayoutProps) {
  const logout = () => router.post("/patient/logout");

  return (
    <div className="min-h-screen bg-[#F6F8FC] pb-24 text-[#0F172A] md:pb-0">
      <Head title={`${title} · Patient`} />
      <header className="mx-auto flex h-16 max-w-[1120px] items-center justify-between gap-4 px-5 md:h-[76px] md:px-8">
        <div className="flex items-center gap-9">
          <Link href={phone ? "/patient" : "/patient/login"} className="flex items-center gap-2.5" aria-label="Docora">
            <img src="/images/icon.svg" alt="" width={100} height={82} className="h-8 w-auto" />
            <span className="text-[19px] font-extrabold tracking-tight">docora</span>
          </Link>
          {phone ? (
            <nav aria-label="Main" className="hidden gap-1 md:flex">
              {items.map((item) => (
                <Link
                  key={item.key}
                  href={item.href}
                  className={cn(
                    "rounded-xl px-4 py-2 text-sm font-bold",
                    active === item.key ? "bg-[#E4ECFB] text-[#08439B]" : "text-slate-600 hover:text-slate-900",
                  )}
                >
                  {item.label}
                </Link>
              ))}
            </nav>
          ) : null}
        </div>
        {phone ? (
          <div className="flex items-center gap-5">
            <span className="hidden text-sm text-slate-600 sm:inline">{phone}</span>
            <button type="button" onClick={logout} className="py-3 text-sm font-semibold hover:text-[#0A5BD3]">
              Log out
            </button>
          </div>
        ) : null}
      </header>

      <main className="mx-auto max-w-[1120px] px-5 pb-16 pt-2 md:px-8">{children}</main>

      {phone ? (
        <nav aria-label="Main" className="fixed inset-x-0 bottom-0 z-30 flex border-t border-[#E3E8F2] bg-white px-3 pb-2.5 pt-2 md:hidden print:hidden">
          {items.map((item) => (
            <Link
              key={item.key}
              href={item.href}
              className={cn(
                "flex flex-1 flex-col items-center justify-center gap-0.5 rounded-xl py-1 text-xs font-bold",
                active === item.key ? "text-[#0A5BD3]" : "text-[#5B6779]",
              )}
            >
              <item.icon className="h-[22px] w-[22px]" aria-hidden />
              {item.label}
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

export function PersonTabs({ options, value, onChange }: { options: { key: string; label: string }[]; value: string; onChange: (key: string) => void }) {
  return (
    <div role="tablist" aria-label="Family members" className="-mx-5 mt-5 flex gap-6 overflow-x-auto border-b border-[#E3E8F2] px-5 md:mx-0 md:mt-6 md:gap-7 md:px-0">
      {options.map((option) => (
        <button
          key={option.key}
          type="button"
          role="tab"
          aria-selected={option.key === value}
          onClick={() => onChange(option.key)}
          className={cn(
            "-mb-px shrink-0 border-b-2 pb-3.5 text-[15px] font-bold",
            option.key === value ? "border-[#0A5BD3] text-[#0F172A]" : "border-transparent text-slate-600 hover:text-slate-900",
          )}
        >
          {option.label}
        </button>
      ))}
    </div>
  );
}
