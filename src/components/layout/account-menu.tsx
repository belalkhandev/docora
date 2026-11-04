"use client";

import { useEffect, useState, type ReactNode } from "react";
import Link from "next/link";
import { AnimatePresence, motion } from "framer-motion";
import { toast } from "sonner";
import { Check, ChevronsUpDown, LogOut, MapPin, Moon, Sun, X } from "lucide-react";
import { cn } from "@/lib/utils";
import { useStoredState } from "@/lib/use-stored-state";
import { Tooltip } from "./tooltip";

export const CHAMBER_STORAGE_KEY = "panel-chamber";

export interface PanelAccount {
  name: string;
  caption: string;
  email?: string;
  badge?: { label: string; tone: "success" | "warning" | "neutral" };
  avatar: ReactNode;
  details: { label: string; value: string }[];
  chambers?: { id: number; name: string; area: string }[];
  links?: { href: string; label: string; icon: ReactNode; external?: boolean }[];
  logout?: () => Promise<void>;
}

interface AccountMenuProps {
  account: PanelAccount;
  collapsed: boolean;
  theme: "light" | "dark";
  onThemeChange: (theme: "light" | "dark") => void;
}

const sectionLabel = "text-[0.68rem] font-semibold uppercase tracking-wider text-slate-400";

const badgeTones = {
  success: "bg-emerald-50 text-emerald-700",
  warning: "bg-amber-50 text-amber-700",
  neutral: "bg-slate-100 text-slate-600",
};

export function AccountMenu({ account, collapsed, theme, onThemeChange }: AccountMenuProps) {
  const [open, setOpen] = useState(false);
  const [chooserOpen, setChooserOpen] = useState(false);
  const [storedChamber, setStoredChamber] = useStoredState<string>(CHAMBER_STORAGE_KEY, "");
  const chambers = account.chambers ?? [];
  const links = account.links ?? [];
  const currentChamber =
    chambers.find((chamber) => String(chamber.id) === storedChamber) ?? chambers[0] ?? null;

  useEffect(() => {
    if (!open && !chooserOpen) return;
    const close = (event: KeyboardEvent) => {
      if (event.key !== "Escape") return;
      if (chooserOpen) setChooserOpen(false);
      else setOpen(false);
    };
    window.addEventListener("keydown", close);
    return () => window.removeEventListener("keydown", close);
  }, [open, chooserOpen]);

  function openChooser() {
    setOpen(false);
    setChooserOpen(true);
  }

  function chooseChamber(id: number) {
    setStoredChamber(String(id));
    setChooserOpen(false);
    const chamber = chambers.find((item) => item.id === id);
    if (chamber) toast.success(`Now working at ${chamber.name}`);
  }

  return (
    <div className="relative p-3">
      <Tooltip label={account.name} enabled={collapsed && !open}>
        <button
          type="button"
          onClick={() => setOpen(!open)}
          aria-haspopup="dialog"
          aria-expanded={open}
          aria-label={collapsed ? `Account: ${account.name}` : undefined}
          className={cn(
            "flex w-full items-center rounded-lg text-left transition-colors hover:bg-slate-100",
            collapsed ? "justify-center py-2" : "gap-3 px-2 py-2",
            open && "bg-slate-100",
          )}
        >
          {account.avatar}
          {collapsed ? null : (
            <>
              <span className="min-w-0 flex-1">
                <span className="block truncate text-sm font-semibold text-slate-900">
                  {account.name}
                </span>
                <span className="block truncate text-xs text-slate-500">
                  {currentChamber?.name ?? account.caption}
                </span>
              </span>
              <ChevronsUpDown className="h-4 w-4 shrink-0 text-slate-400" />
            </>
          )}
        </button>
      </Tooltip>

      <AnimatePresence>
        {open ? (
          <>
            <button
              type="button"
              aria-label="Close account menu"
              onClick={() => setOpen(false)}
              className="fixed inset-0 z-40 cursor-default"
            />
            <motion.div
              role="dialog"
              aria-label="Account"
              initial={{ opacity: 0, y: 8, scale: 0.97 }}
              animate={{ opacity: 1, y: 0, scale: 1 }}
              exit={{ opacity: 0, y: 8, scale: 0.97 }}
              transition={{ duration: 0.16, ease: "easeOut" }}
              style={{ transformOrigin: "bottom left" }}
              className={cn(
                "absolute z-50 flex max-h-[calc(100vh-1.5rem)] w-[22rem] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl",
                collapsed
                  ? "bottom-3 left-full ml-3"
                  : "bottom-3 left-full ml-3 lg:bottom-full lg:left-3 lg:ml-0 lg:mb-2",
              )}
            >
              <div className="overflow-y-auto">
                <div className="flex items-start gap-4 bg-slate-50 p-5">
                  <div className="shrink-0 [&>*]:h-14 [&>*]:w-14 [&>*]:text-lg">
                    {account.avatar}
                  </div>
                  <div className="min-w-0 flex-1">
                    <p className="truncate text-base font-bold text-slate-900">{account.name}</p>
                    <p className="truncate text-sm text-slate-500">{account.caption}</p>
                    {account.email ? (
                      <p className="mt-1 truncate text-xs text-slate-500">{account.email}</p>
                    ) : null}
                    {account.badge ? (
                      <span
                        className={cn(
                          "mt-2 inline-block rounded px-2 py-0.5 text-[0.68rem] font-semibold uppercase tracking-wide",
                          badgeTones[account.badge.tone],
                        )}
                      >
                        {account.badge.label}
                      </span>
                    ) : null}
                  </div>
                </div>

                {currentChamber ? (
                  <div className="border-t border-slate-100 p-4">
                    <p className={sectionLabel}>Working at</p>
                    <div className="mt-2 flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2.5">
                      <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-700">
                        <MapPin className="h-4 w-4" />
                      </span>
                      <span className="min-w-0 flex-1">
                        <span className="block truncate text-sm font-semibold text-slate-900">
                          {currentChamber.name}
                        </span>
                        <span className="block truncate text-xs text-slate-500">
                          {currentChamber.area}
                        </span>
                      </span>
                      {chambers.length > 1 ? (
                        <button
                          type="button"
                          onClick={openChooser}
                          className="shrink-0 rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand-600 hover:text-brand-700"
                        >
                          Change
                        </button>
                      ) : null}
                    </div>
                  </div>
                ) : null}

                {account.details.length > 0 ? (
                  <dl className="grid grid-cols-2 gap-x-4 gap-y-3 border-t border-slate-100 p-4">
                    {account.details.map((detail) => (
                      <div key={detail.label} className="min-w-0">
                        <dt className={sectionLabel}>{detail.label}</dt>
                        <dd className="mt-0.5 truncate text-sm font-medium text-slate-800">
                          {detail.value}
                        </dd>
                      </div>
                    ))}
                  </dl>
                ) : null}

                {links.length > 0 ? (
                  <ul className="border-t border-slate-100 p-2">
                    {links.map((link) => (
                      <li key={link.href}>
                        <Link
                          href={link.href}
                          target={link.external ? "_blank" : undefined}
                          onClick={() => setOpen(false)}
                          className="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 [&_svg]:h-4 [&_svg]:w-4 [&_svg]:text-slate-400"
                        >
                          {link.icon}
                          {link.label}
                        </Link>
                      </li>
                    ))}
                  </ul>
                ) : null}

                <div className="flex items-center justify-between gap-3 border-t border-slate-100 p-4">
                  <p className={sectionLabel}>Appearance</p>
                  <div className="grid grid-cols-2 gap-1 rounded-lg bg-slate-100 p-1">
                    {(["light", "dark"] as const).map((option) => (
                      <button
                        key={option}
                        type="button"
                        onClick={() => onThemeChange(option)}
                        aria-pressed={theme === option}
                        aria-label={`${option} mode`}
                        className={cn(
                          "flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold capitalize transition-colors",
                          theme === option
                            ? "bg-white text-slate-900 shadow-sm"
                            : "text-slate-500 hover:text-slate-900",
                        )}
                      >
                        {option === "light" ? (
                          <Sun className="h-3.5 w-3.5" />
                        ) : (
                          <Moon className="h-3.5 w-3.5" />
                        )}
                        {option}
                      </button>
                    ))}
                  </div>
                </div>
              </div>

              {account.logout ? (
                <form action={account.logout} className="border-t border-slate-100 bg-slate-50 p-3">
                  <button
                    type="submit"
                    className="flex h-10 w-full items-center justify-center gap-2 rounded-md border border-rose-200 bg-white text-sm font-semibold text-rose-600 hover:bg-rose-50"
                  >
                    <LogOut className="h-4 w-4" />
                    Log out
                  </button>
                </form>
              ) : null}
            </motion.div>
          </>
        ) : null}
      </AnimatePresence>

      <AnimatePresence>
        {chooserOpen ? (
          <div className="fixed inset-0 z-[70] flex items-center justify-center p-4">
            <motion.button
              type="button"
              aria-label="Close chamber chooser"
              onClick={() => setChooserOpen(false)}
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              className="absolute inset-0 cursor-default bg-black/50"
            />
            <motion.div
              role="dialog"
              aria-modal="true"
              aria-label="Choose chamber"
              initial={{ opacity: 0, y: 16, scale: 0.97 }}
              animate={{ opacity: 1, y: 0, scale: 1 }}
              exit={{ opacity: 0, y: 16, scale: 0.97 }}
              transition={{ duration: 0.18, ease: "easeOut" }}
              className="relative w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-2xl"
            >
              <div className="flex items-start justify-between gap-4">
                <div>
                  <h2 className="font-display text-xl font-bold text-slate-900">Choose chamber</h2>
                  <p className="mt-1 text-sm text-slate-500">
                    Prescriptions will use this chamber by default.
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => setChooserOpen(false)}
                  aria-label="Close"
                  className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                >
                  <X className="h-5 w-5" />
                </button>
              </div>
              <ul className="mt-5 space-y-2" role="radiogroup" aria-label="Chamber">
                {chambers.map((chamber) => {
                  const selected = chamber.id === currentChamber?.id;
                  return (
                    <li key={chamber.id}>
                      <button
                        type="button"
                        role="radio"
                        aria-checked={selected}
                        onClick={() => chooseChamber(chamber.id)}
                        className={cn(
                          "flex w-full items-center gap-3 rounded-lg border px-4 py-3.5 text-left transition-colors",
                          selected
                            ? "border-brand-600 bg-brand-50"
                            : "border-slate-200 hover:border-slate-300 hover:bg-slate-50",
                        )}
                      >
                        <span
                          className={cn(
                            "flex h-10 w-10 shrink-0 items-center justify-center rounded-md",
                            selected ? "bg-brand-600 text-white" : "bg-slate-100 text-slate-500",
                          )}
                        >
                          <MapPin className="h-5 w-5" />
                        </span>
                        <span className="min-w-0 flex-1">
                          <span className="block truncate text-sm font-semibold text-slate-900">
                            {chamber.name}
                          </span>
                          <span className="block truncate text-xs text-slate-500">
                            {chamber.area}
                          </span>
                        </span>
                        {selected ? (
                          <Check className="h-5 w-5 shrink-0 text-brand-600" strokeWidth={3} />
                        ) : null}
                      </button>
                    </li>
                  );
                })}
              </ul>
            </motion.div>
          </div>
        ) : null}
      </AnimatePresence>
    </div>
  );
}
