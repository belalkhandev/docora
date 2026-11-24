import { Head, Link, router, usePage } from "@inertiajs/react";
import { CalendarDays, FileText, House, LogOut, Phone } from "lucide-react";
import { useEffect, useRef, useState, type ReactNode } from "react";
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
  return (
    <div className="min-h-screen bg-[#F6F8FC] pb-24 text-[#0F172A] md:pb-0">
      <Head title={`${title} · Patient`} />
      <header className="mx-auto flex h-16 max-w-[1120px] items-center justify-between gap-4 px-5 md:h-[76px] md:px-8">
        <div className="flex items-center gap-9">
          <Link href={phone ? "/patient" : "/patient/login"} className="flex items-center gap-2.5" aria-label="Docora">
            <img src="/images/logo.svg" alt="Docora" width={300} height={82} className="h-9 w-auto md:h-10" />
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
        {phone ? <AccountMenu phone={phone} /> : null}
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

const initials = (name: string) =>
  name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join("") || "P";

function AccountMenu({ phone }: { phone: string }) {
  const account = usePage<{ account?: { name: string; phone: string } }>().props.account;
  const name = account?.name ?? "";
  const [open, setOpen] = useState(false);
  const box = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;

    const close = (event: MouseEvent | KeyboardEvent) => {
      if (event instanceof KeyboardEvent ? event.key === "Escape" : !box.current?.contains(event.target as Node)) setOpen(false);
    };

    document.addEventListener("mousedown", close);
    document.addEventListener("keydown", close);

    return () => {
      document.removeEventListener("mousedown", close);
      document.removeEventListener("keydown", close);
    };
  }, [open]);

  return (
    <div ref={box} className="relative print:hidden">
      <button
        type="button"
        aria-label="Account"
        aria-haspopup="menu"
        aria-expanded={open}
        onClick={() => setOpen((value) => !value)}
        className="flex h-10 w-10 items-center justify-center rounded-full bg-[#E4ECFB] text-sm font-extrabold text-[#08439B] ring-2 ring-transparent transition hover:ring-[#BFD4F8] focus-visible:ring-[#0A5BD3] aria-expanded:ring-[#BFD4F8]"
      >
        {initials(name)}
      </button>
      {open ? (
        <div role="menu" className="absolute right-0 top-[calc(100%+10px)] z-40 w-72 rounded-2xl border border-[#E3E8F2] bg-white p-2 shadow-[0_16px_40px_rgba(15,23,42,0.14)]">
          <div className="flex items-center gap-3 px-3 py-3.5">
            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#E4ECFB] text-base font-extrabold text-[#08439B]">{initials(name)}</span>
            <div className="min-w-0">
              <p className="truncate text-[15px] font-bold">{name || "Patient"}</p>
              <p className="mt-0.5 flex items-center gap-1.5 text-[13px] text-slate-600">
                <Phone className="h-3.5 w-3.5 shrink-0" aria-hidden />
                {phone}
              </p>
            </div>
          </div>
          <button
            type="button"
            role="menuitem"
            onClick={() => router.post("/patient/logout")}
            className="flex w-full items-center gap-2.5 rounded-xl border-t border-[#EEF1F7] px-3 py-3 text-sm font-semibold text-[#B42346] hover:bg-[#FDECEF]"
          >
            <LogOut className="h-4 w-4" aria-hidden />
            Log out
          </button>
        </div>
      ) : null}
    </div>
  );
}
