import { Head } from "@inertiajs/react";
import { ShieldCheck, type LucideIcon } from "lucide-react";
import type { ReactNode } from "react";

/** The texts of the patient's login pages, in the language of the reader. */
export type PortalWords = Record<
  | "login" | "welcome" | "help" | "phone" | "send" | "sending" | "enter" | "sent" | "code_label" | "digit"
  | "checking" | "no_code" | "again" | "again_in" | "other" | "private" | "wrong",
  string
>;

interface AuthShellProps {
  title: string;
  icon?: LucideIcon;
  heading: string;
  description: ReactNode;
  note: string;
  children: ReactNode;
}

export function AuthShell({ title, icon: Icon, heading, description, note, children }: AuthShellProps) {
  return (
    <div className="relative isolate flex min-h-dvh flex-col overflow-hidden bg-white text-[#0F172A] sm:bg-[#F6F8FC]">
      <Head title={title} />

      <div
        aria-hidden
        className="pointer-events-none absolute inset-x-0 top-0 -z-10 hidden h-[420px] sm:block bg-[radial-gradient(ellipse_at_top,rgba(10,91,211,0.14),transparent_70%)]"
      />

      <header className="flex justify-center px-4 pt-[max(2rem,env(safe-area-inset-top))] sm:pt-12">
        <a href="/" aria-label="Docora home" className="inline-block rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0A5BD3]">
          <img src="/images/logo.svg" alt="Docora" width={300} height={82} className="h-9 w-auto sm:h-10" />
        </a>
      </header>

      <main className="flex flex-1 items-center justify-center px-6 pb-[max(3rem,env(safe-area-inset-bottom))] pt-8 sm:px-4 sm:py-12">
        <div className="w-full max-w-[420px]">
          <section className="sm:rounded-3xl sm:border sm:border-[#E3E8F2] sm:bg-white sm:px-9 sm:py-10 sm:shadow-[0_1px_2px_rgba(15,23,42,0.04),0_16px_40px_-16px_rgba(10,91,211,0.22)]">
            <div className="text-center">
              {Icon ? (
                <span className="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#E4ECFB] text-[#0A5BD3]">
                  <Icon className="h-7 w-7" aria-hidden />
                </span>
              ) : null}
              <h1 className="text-[1.75rem] font-bold tracking-tight">{heading}</h1>
              <p className="mx-auto mt-2 max-w-[320px] text-[15px] leading-6 text-slate-600">{description}</p>
            </div>
            <div className="mt-8">{children}</div>
          </section>

          <p className="mt-8 flex items-center justify-center gap-2 text-center text-[13px] leading-5 text-slate-500">
            <ShieldCheck className="h-4 w-4 shrink-0 text-emerald-600" aria-hidden />
            {note}
          </p>
        </div>
      </main>

    </div>
  );
}

export const authButtonClass =
  "inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#0A5BD3] text-base font-bold text-white transition-[background-color,transform] hover:bg-[#08439B] active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0A5BD3] disabled:pointer-events-none disabled:opacity-50";
