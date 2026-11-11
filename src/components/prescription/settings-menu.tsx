"use client";

import { Link } from "@inertiajs/react";
import { Settings } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { prescriptionSettingsItems, printSettingsTabs, printTabHref } from "@/config/settings-nav";
import { routes } from "@/config/site";
import { cn } from "@/lib/utils";

const HINTS: Record<string, string> = {
  "Writing layout": "Sections, order and fonts",
  "Print setup": "Paper, margins, header and footer",
  "Quick presets": "Suggestions for each section",
};

export function PrescriptionSettingsMenu() {
  const [open, setOpen] = useState(false);
  const root = useRef<HTMLDivElement>(null);
  const button = useRef<HTMLButtonElement>(null);

  useEffect(() => {
    if (!open) return;

    const close = (event: MouseEvent) => {
      if (!root.current?.contains(event.target as Node)) setOpen(false);
    };
    const escape = (event: KeyboardEvent) => {
      if (event.key !== "Escape") return;
      setOpen(false);
      button.current?.focus();
    };

    window.addEventListener("mousedown", close);
    window.addEventListener("keydown", escape);

    return () => {
      window.removeEventListener("mousedown", close);
      window.removeEventListener("keydown", escape);
    };
  }, [open]);

  return (
    <div ref={root} className="relative shrink-0">
      <button
        ref={button}
        type="button"
        aria-haspopup="menu"
        aria-expanded={open}
        aria-label="Prescription settings"
        title="Prescription settings"
        onClick={() => setOpen((value) => !value)}
        className={cn(
          "flex h-9 w-9 items-center justify-center rounded-md border border-[#136AFB] text-[#136AFB] hover:bg-blue-50",
          open ? "bg-blue-50" : "bg-white",
        )}
      >
        <Settings className="h-[18px] w-[18px]" strokeWidth={1.8} />
      </button>

      {open ? (
        <div
          role="menu"
          aria-label="Prescription settings"
          className="absolute right-0 top-full z-50 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg"
        >
          {prescriptionSettingsItems.map((item) => (
            <div key={item.href}>
              <Link
                href={item.href}
                role="menuitem"
                onClick={() => setOpen(false)}
                className="block rounded-lg px-3 py-2.5 hover:bg-slate-100"
              >
                <span className="block text-sm font-medium text-slate-900">{item.label}</span>
                <span className="block text-xs text-slate-500">{HINTS[item.label]}</span>
              </Link>
              {item.href === routes.rxPrintLayout ? (
                <div className="ml-3 border-l border-slate-200 pl-2">
                  {printSettingsTabs.map((tab) => (
                    <Link
                      key={tab.key}
                      href={printTabHref(tab.key)}
                      role="menuitem"
                      onClick={() => setOpen(false)}
                      className="block rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                    >
                      {tab.label}
                    </Link>
                  ))}
                </div>
              ) : null}
            </div>
          ))}
        </div>
      ) : null}
    </div>
  );
}
