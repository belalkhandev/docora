"use client";

import { useEffect, useState, type ReactNode } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { AnimatePresence, motion } from "framer-motion";
import { toast } from "sonner";
import { Check, ChevronRight, ChevronsUpDown, CloudOff, LogOut, MapPin, X } from "lucide-react";
import { cn } from "@/lib/utils";
import { useStoredState } from "@/lib/use-stored-state";
import { Tooltip } from "./tooltip";

export const CHAMBER_STORAGE_KEY = "panel-chamber";

export type PanelTheme = "light" | "split" | "dark";

const THEME_OPTIONS = [
  { value: "light", short: "Light", label: "Light", side: "bg-slate-200", page: "bg-slate-50", bar: "bg-slate-300", card: "bg-white" },
  { value: "split", short: "Sidebar", label: "Dark sidebar, light content", side: "bg-slate-800", page: "bg-slate-50", bar: "bg-slate-500", card: "bg-white" },
  { value: "dark", short: "Dark", label: "Dark", side: "bg-slate-800", page: "bg-slate-950", bar: "bg-slate-500", card: "bg-slate-900" },
] as const;

function ThemeThumb({ option }: { option: (typeof THEME_OPTIONS)[number] }) {
  return (
    <span aria-hidden className="flex h-full w-full overflow-hidden rounded-[5px]">
      <span className={cn("flex w-[30%] flex-col gap-[3px] p-[3px]", option.side)}>
        <span className={cn("h-[3px] rounded-full", option.bar)} />
        <span className={cn("h-[3px] w-3/4 rounded-full", option.bar)} />
        <span className={cn("h-[3px] w-3/4 rounded-full", option.bar)} />
      </span>
      <span className={cn("flex flex-1 flex-col gap-[3px] p-[3px]", option.page)}>
        <span className={cn("h-[3px] w-1/2 rounded-full", option.bar)} />
        <span className={cn("flex-1 rounded-[2px]", option.card)} />
      </span>
    </span>
  );
}

export interface PanelAccount {
  name: string;
  caption: string;
  email?: string;
  badge?: { label: string; tone: "success" | "warning" | "neutral" };
  avatar: ReactNode;
  details: { label: string; value: string }[];
  chambers?: { id: number; name: string; area: string }[];
  links?: { href: string; label: string; icon: ReactNode; external?: boolean }[];
  /** Opens the panel for work without internet. */
  onOffline?: () => void;
  logout?: () => Promise<void>;
}

interface AccountMenuProps {
  account: PanelAccount;
  collapsed: boolean;
  theme: PanelTheme;
  onThemeChange: (theme: PanelTheme) => void;
  dark?: boolean;
}

const sectionLabel = "text-[0.68rem] font-semibold uppercase tracking-wider text-slate-400";

const badgeTones = {
  success: "bg-emerald-50 text-emerald-700",
  warning: "bg-amber-50 text-amber-700",
  neutral: "bg-slate-100 text-slate-600",
};

export function AccountMenu({ account, collapsed, theme, onThemeChange, dark = false }: AccountMenuProps) {
  const pathname = usePathname();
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
            "flex w-full items-center rounded-lg text-left transition-colors",
            dark ? "hover:bg-[rgba(255,255,255,0.1)]" : "hover:bg-slate-100",
            collapsed ? "justify-center py-2" : "gap-3 px-2 py-2",
            open && (dark ? "bg-[rgba(255,255,255,0.1)]" : "bg-slate-100"),
          )}
        >
          {account.avatar}
          {collapsed ? null : (
            <>
              <span className="min-w-0 flex-1">
                <span className={cn("block truncate text-sm font-semibold", dark ? "text-white" : "text-slate-900")}>
                  {account.name}
                </span>
                <span className={cn("block truncate text-xs", dark ? "text-[#94a3b8]" : "text-slate-500")}>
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
                "absolute z-50 flex max-h-[calc(100vh-1.5rem)] w-[22rem] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl",
                collapsed
                  ? "bottom-3 left-full ml-3"
                  : "bottom-3 left-full ml-3 lg:bottom-full lg:left-3 lg:ml-0 lg:mb-2",
              )}
            >
              <div className="overflow-y-auto">
                <div className="flex items-center gap-3.5 px-5 pb-4 pt-5">
                  <div className="shrink-0 [&>*]:h-12 [&>*]:w-12 [&>*]:text-base">{account.avatar}</div>
                  <div className="min-w-0 flex-1">
                    <div className="flex items-center gap-2">
                      <p className="truncate text-[0.95rem] font-bold text-slate-900">{account.name}</p>
                      {account.badge ? (
                        <span
                          className={cn(
                            "shrink-0 rounded-full px-2 py-0.5 text-[0.62rem] font-semibold uppercase tracking-wide",
                            badgeTones[account.badge.tone],
                          )}
                        >
                          {account.badge.label}
                        </span>
                      ) : null}
                    </div>
                    <p className="truncate text-sm text-slate-500">{account.caption}</p>
                    {account.email ? <p className="truncate text-xs text-slate-400">{account.email}</p> : null}
                  </div>
                </div>

                {currentChamber ? (
                  <div className="mx-5 mb-4">
                    <p className={cn(sectionLabel, "mb-1.5")}>Working at</p>
                    <div className="flex items-center gap-3 rounded-lg border border-slate-200 p-2.5">
                      <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                        <MapPin className="h-4 w-4" />
                      </span>
                      <span className="min-w-0 flex-1">
                        <span className="block truncate text-sm font-semibold text-slate-900">{currentChamber.name}</span>
                        <span className="block truncate text-xs text-slate-500">{currentChamber.area}</span>
                      </span>
                      {chambers.length > 1 ? (
                        <button
                          type="button"
                          onClick={openChooser}
                          className="shrink-0 rounded-md px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50"
                        >
                          Change
                        </button>
                      ) : null}
                    </div>
                  </div>
                ) : null}

                {links.length > 0 || account.onOffline ? (
                  <ul className="border-t border-slate-100 p-2">
                    {links.map((link) => (
                      <li key={link.href}>
                        <Link
                          href={link.href}
                          aria-current={pathname === link.href ? "page" : undefined}
                          target={link.external ? "_blank" : undefined}
                          onClick={() => setOpen(false)}
                          className="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900"
                        >
                          <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500 group-hover:bg-white [&_svg]:h-4 [&_svg]:w-4">
                            {link.icon}
                          </span>
                          <span className="flex-1">{link.label}</span>
                          <ChevronRight className="h-4 w-4 text-slate-300 group-hover:text-slate-500" />
                        </Link>
                      </li>
                    ))}
                    {account.onOffline ? (
                      <li>
                        <button
                          type="button"
                          onClick={() => {
                            setOpen(false);
                            account.onOffline?.();
                          }}
                          className="group flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900"
                        >
                          <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500 group-hover:bg-white">
                            <CloudOff className="h-4 w-4" />
                          </span>
                          <span className="flex-1">Offline use</span>
                          <ChevronRight className="h-4 w-4 text-slate-300 group-hover:text-slate-500" />
                        </button>
                      </li>
                    ) : null}
                  </ul>
                ) : null}

                <div className="border-t border-slate-100 px-5 py-4">
                  <p className={cn(sectionLabel, "mb-2")}>Appearance</p>
                  <div className="grid grid-cols-3 gap-2">
                    {THEME_OPTIONS.map((option) => {
                      const selected = theme === option.value;

                      return (
                        <button
                          key={option.value}
                          type="button"
                          onClick={() => onThemeChange(option.value)}
                          aria-pressed={selected}
                          aria-label={option.label}
                          title={option.label}
                          className="group flex flex-col items-center gap-1.5 outline-none"
                        >
                          <span
                            className={cn(
                              "relative block h-11 w-full rounded-lg p-1 ring-1 transition group-focus-visible:ring-2 group-focus-visible:ring-brand-600",
                              selected ? "ring-2 ring-brand-600" : "ring-slate-200 group-hover:ring-slate-400",
                            )}
                          >
                            <ThemeThumb option={option} />
                            {selected ? (
                              <span className="absolute -right-1.5 -top-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-brand-600 text-white">
                                <Check className="h-2.5 w-2.5" strokeWidth={3} />
                              </span>
                            ) : null}
                          </span>
                          <span className={cn("text-[0.68rem] font-medium", selected ? "text-slate-900" : "text-slate-500")}>
                            {option.short}
                          </span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              </div>

              {account.logout ? (
                <form action={account.logout} className="border-t border-slate-100 p-2">
                  <button
                    type="submit"
                    className="flex h-10 w-full items-center gap-3 rounded-lg px-3 text-sm font-semibold text-rose-600 hover:bg-rose-50"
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
