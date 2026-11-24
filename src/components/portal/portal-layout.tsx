import { Head, router } from "@inertiajs/react";
import { LogOut } from "lucide-react";
import type { ReactNode } from "react";
import { Button } from "@/components/ui/button";

interface PortalLayoutProps {
  title: string;
  phone?: string;
  children: ReactNode;
}

export function PortalLayout({ title, phone, children }: PortalLayoutProps) {
  return (
    <div className="min-h-screen bg-slate-50 text-slate-900">
      <Head title={`${title} · Patient`} />
      <header className="border-b border-slate-200 bg-white">
        <div className="mx-auto flex h-16 max-w-3xl items-center justify-between px-4">
          <a href="/patient" aria-label="Docora">
            <img src="/images/logo.svg" alt="Docora" width={300} height={82} className="h-9 w-auto" />
          </a>
          {phone ? (
            <div className="flex items-center gap-3">
              <span className="hidden text-sm text-slate-500 sm:inline">{phone}</span>
              <Button variant="secondary" size="sm" onClick={() => router.post("/patient/logout")}>
                <LogOut className="h-3.5 w-3.5" aria-hidden />
                Log out
              </Button>
            </div>
          ) : null}
        </div>
      </header>
      <main className="mx-auto max-w-3xl px-4 py-6 sm:py-10">{children}</main>
    </div>
  );
}
