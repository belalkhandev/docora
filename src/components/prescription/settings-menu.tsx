"use client";

import { Link } from "@inertiajs/react";
import { Settings } from "lucide-react";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { SwitchLook } from "@/components/ui/switch";
import { prescriptionSettingsItems, printSettingsTabs, printTabHref } from "@/config/settings-nav";
import { routes } from "@/config/site";
import { cn } from "@/lib/utils";

const HINTS: Record<string, string> = {
  "Writing layout": "Sections, order and fonts",
  "Print setup": "Paper, margins, header and footer",
  "Quick presets": "Suggestions for each section",
};

/** An on/off row for the top of the menu. The menu stays open, so the change can be seen on the page. */
export function QuickToggle({
  label,
  hint,
  checked,
  onChange,
}: {
  label: string;
  hint?: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
}) {
  return (
    <button
      type="button"
      role="menuitemcheckbox"
      aria-checked={checked}
      onClick={() => onChange(!checked)}
      className="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left hover:bg-slate-100"
    >
      <span className="min-w-0 flex-1">
        <span className="block text-sm font-medium text-slate-900">{label}</span>
        {hint ? <span className="block text-xs text-slate-500">{hint}</span> : null}
      </span>
      <SwitchLook checked={checked} />
    </button>
  );
}

/**
 * The gear menu of the prescription pages. `children` are quick settings (`QuickToggle`s) shown above the links, and
 * `notice` says which of them is on: the gear then shows a dot, so a hidden header is not forgotten.
 */
export function PrescriptionSettingsMenu({ children, notice }: { children?: ReactNode; notice?: string }) {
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
        aria-label={notice ? `Prescription settings (${notice})` : "Prescription settings"}
        title={notice ? `Prescription settings · ${notice}` : "Prescription settings"}
        onClick={() => setOpen((value) => !value)}
        className={cn(
          "relative flex h-9 w-9 items-center justify-center rounded-md border border-[#136AFB] text-[#136AFB] hover:bg-blue-50",
          open ? "bg-blue-50" : "bg-white",
        )}
      >
        <Settings className="h-[18px] w-[18px]" strokeWidth={1.8} />
        {notice ? <span aria-hidden className="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full border-2 border-white bg-[#136AFB]" /> : null}
      </button>

      {open ? (
        <div
          role="menu"
          aria-label="Prescription settings"
          className="absolute right-0 top-full z-50 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg"
        >
          {children ? (
            <div role="group" aria-labelledby="rx-quick-settings" className="mb-1.5 border-b border-slate-100 pb-1.5">
              <p id="rx-quick-settings" className="px-3 pb-1 pt-1.5 text-[0.68rem] font-semibold uppercase tracking-wider text-slate-400">
                Quick settings
              </p>
              {children}
            </div>
          ) : null}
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
