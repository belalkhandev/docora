import { Head } from "@inertiajs/react";
import { CalendarDays, FileText, ShieldCheck } from "lucide-react";
import type { ReactNode } from "react";

const perks = [
  { icon: FileText, text: "Every prescription from your doctors, in one place" },
  { icon: CalendarDays, text: "Your appointments and what is coming up next" },
  { icon: ShieldCheck, text: "Private to you, protected by a code sent to your phone" },
];

export function AuthShell({ title, children }: { title: string; children: ReactNode }) {
  return (
    <div className="grid min-h-screen bg-white text-[#0F172A] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
      <Head title={`${title} · Patient`} />

      <aside className="relative hidden overflow-hidden bg-gradient-to-br from-[#0A5BD3] to-[#062F73] p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div className="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-white/10" />
        <div className="pointer-events-none absolute -bottom-32 -left-20 h-80 w-80 rounded-full bg-white/5" />
        <a href="/" aria-label="Docora home" className="relative w-fit">
          <img src="/images/logo-white.svg" alt="Docora" width={300} height={82} className="h-10 w-auto" />
        </a>
        <div className="relative">
          <h2 className="text-4xl font-extrabold leading-tight tracking-tight">Your health records, always with you.</h2>
          <ul className="mt-10 space-y-5">
            {perks.map(({ icon: Icon, text }) => (
              <li key={text} className="flex items-start gap-3.5 text-base leading-6 text-blue-50">
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15">
                  <Icon className="h-5 w-5" aria-hidden />
                </span>
                <span className="pt-1.5">{text}</span>
              </li>
            ))}
          </ul>
        </div>
        <p className="relative text-sm text-blue-100">© Docora</p>
      </aside>

      <main className="flex min-h-screen flex-col px-6 py-8 sm:px-10">
        <div className="lg:hidden">
          <a href="/" aria-label="Docora home" className="inline-block">
            <img src="/images/logo.svg" alt="Docora" width={300} height={82} className="h-9 w-auto" />
          </a>
        </div>
        <div className="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-10">{children}</div>
        <p className="text-center text-sm text-slate-500">
          Are you a doctor?{" "}
          <a href="/login" className="font-semibold text-[#0A5BD3] hover:underline">
            Doctor login
          </a>
        </p>
      </main>
    </div>
  );
}
