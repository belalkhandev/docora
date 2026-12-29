"use client";

import { Fragment, useState, type CSSProperties, type ReactNode } from "react";
import { usePage } from "@inertiajs/react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { AnimatePresence, MotionConfig, motion } from "framer-motion";
import { ArrowLeft, ChevronDown, Menu, ChevronsLeft, ChevronsRight, X } from "lucide-react";
import { cn } from "@/lib/utils";
import { useDocumentTheme } from "@/lib/use-document-theme";
import { useStoredState } from "@/lib/use-stored-state";
import { useResumePath } from "@/lib/prescription/resume";
import type { NotificationBellConfig } from "@/types/notification";
import { AccountMenu, type PanelAccount, type PanelTheme } from "./account-menu";
import { Brand } from "./brand";
import { ImpersonationBanner, type Impersonating } from "./impersonation-banner";
import { NotificationBell } from "./notification-bell";
import { Tooltip } from "./tooltip";
import { PANEL_ACTIONS_SLOT, PANEL_TITLE_SLOT } from "./page-header";

export interface PanelNavItem {
  href: string;
  label: string;
  icon: ReactNode;
  exact?: boolean;
  native?: boolean;
  section?: string;
  badge?: number;
  activePath?: string;
  match?: (pathname: string) => boolean;
  children?: { href: string; label: string; exact?: boolean }[];
}

interface PanelShellProps {
  homeHref: string;
  navItems: PanelNavItem[];
  account: PanelAccount;
  /** Beside the bell, for example whether everything was saved. */
  status?: ReactNode;
  children: ReactNode;
}

const itemBase =
  "relative flex items-center rounded-lg text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600";
const itemIdle = "text-slate-600 hover:bg-slate-100 hover:text-slate-900";
const itemIdleDark = "text-[#cbd5e1] hover:bg-[rgba(255,255,255,0.1)] hover:text-white";
const itemActiveDark = "bg-[rgba(255,255,255,0.15)] text-white";
const itemActive = "bg-brand-50 text-brand-700 [.theme-dark_&]:bg-slate-50 [.theme-dark_&]:text-brand-500";
const iconButton =
  "flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900";

function isActive(pathname: string, href: string, exact = false) {
  return exact ? pathname === href : pathname === href || pathname.startsWith(`${href}/`);
}

function NavGroup({ item, collapsed, dark }: { item: PanelNavItem; collapsed: boolean; dark: boolean }) {
  const idle = dark ? itemIdleDark : itemIdle;
  const on = dark ? itemActiveDark : itemActive;
  const pathname = usePathname();
  const children = item.children ?? [];
  const active = children.some((child) => isActive(pathname, child.href, child.exact));
  const [open, setOpen] = useState(active);

  if (collapsed) {
    return (
      <Tooltip label={item.label}>
        <Link
          href={children[0].href}
          aria-label={item.label}
          className={cn(itemBase, "h-12 w-12 justify-center", active ? on : idle)}
        >
          {item.icon}
        </Link>
      </Tooltip>
    );
  }

  return (
    <div>
      <button
        type="button"
        onClick={() => setOpen(!open)}
        aria-expanded={open}
        className={cn(itemBase, "w-full gap-3 px-3 py-2.5", active ? (dark ? "text-white" : "text-brand-700") : idle)}
      >
        {item.icon}
        <span className="flex-1 text-left">{item.label}</span>
        <ChevronDown className={cn("h-4 w-4 transition-transform", open && "rotate-180")} />
      </button>
      {open ? (
        <div className={cn("ml-5 mt-1 space-y-1 border-l pl-3", dark ? "border-[rgba(255,255,255,0.15)]" : "border-slate-200")}>
          {children.map((child) => (
            <Link
              key={child.href}
              href={child.href}
              aria-current={isActive(pathname, child.href, child.exact) ? "page" : undefined}
              className={cn(
                itemBase,
                "px-3 py-2",
                isActive(pathname, child.href, child.exact) ? on : idle,
              )}
            >
              {child.label}
            </Link>
          ))}
        </div>
      ) : null}
    </div>
  );
}

function NavSection({ label, first, collapsed, dark }: { label: string; first: boolean; collapsed: boolean; dark: boolean }) {
  if (collapsed) return first ? null : <div role="separator" className={cn("mx-3 my-2 border-t", dark ? "border-[rgba(255,255,255,0.15)]" : "border-slate-200")} />;

  return (
    <p
      className={cn(
        "px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider",
        dark ? "text-[#94a3b8]" : "text-slate-500",
        first ? "pt-0" : "pt-4",
      )}
    >
      {label}
    </p>
  );
}

function NavItems({ items, collapsed, dark = false }: { items: PanelNavItem[]; collapsed: boolean; dark?: boolean }) {
  const pathname = usePathname();

  return (
    <nav className={cn("flex flex-col gap-1", collapsed ? "px-0" : "px-3")}>
      {items.map((item, index) => {
        const heading = item.section && item.section !== items[index - 1]?.section ? item.section : null;
        const section = heading ? <NavSection label={heading} first={index === 0} collapsed={collapsed} dark={dark} /> : null;

        if (item.children?.length) {
          return (
            <Fragment key={item.label}>
              {section}
              <NavGroup item={item} collapsed={collapsed} dark={dark} />
            </Fragment>
          );
        }

        const active = item.match ? item.match(pathname) : isActive(pathname, item.activePath ?? item.href, item.exact);
        const Anchor = item.native ? "a" : Link;

        return (
          <Fragment key={item.href}>
            {section}
            <Tooltip label={item.label} enabled={collapsed}>
              <Anchor
                href={item.href}
                aria-label={collapsed ? item.label : undefined}
                aria-current={active ? "page" : undefined}
                className={cn(
                  itemBase,
                  collapsed ? "h-12 w-12 justify-center" : "gap-3 px-3 py-2.5",
                  active ? (dark ? itemActiveDark : itemActive) : dark ? itemIdleDark : itemIdle,
                )}
              >
                {item.icon}
                {collapsed ? null : <span className="flex-1">{item.label}</span>}
                {item.badge ? (
                  <span
                    className={cn(
                      "flex items-center justify-center rounded-full bg-[#E11D48] text-xs font-bold text-white",
                      collapsed ? "absolute right-1 top-1 h-4 min-w-4 px-1 text-[10px]" : "h-5 min-w-5 px-1.5",
                    )}
                    aria-label={`${item.badge} pending`}
                  >
                    {item.badge}
                  </span>
                ) : null}
              </Anchor>
            </Tooltip>
          </Fragment>
        );
      })}
    </nav>
  );
}

export function PanelShell({ homeHref, navItems, account, status, children }: PanelShellProps) {
  const [sidebar, setSidebar] = useStoredState<"open" | "collapsed">("panel-sidebar", "open");
  const [theme, setTheme] = useStoredState<PanelTheme>("panel-theme", "light");
  const [mobileOpen, setMobileOpen] = useState(false);
  const collapsed = sidebar === "collapsed";
  const dark = theme === "dark";
  const darkSidebar = theme === "split" || dark;
  const pathname = usePathname();
  const resume = useResumePath();
  const resumeHere = resume !== null && pathname.replace(/\/$/, "") === resume;
  const { impersonating = null, notifications = null } = usePage<{
    impersonating?: Impersonating | null;
    notifications?: NotificationBellConfig | null;
  }>().props;

  useDocumentTheme(dark);

  return (
    <MotionConfig reducedMotion="user">
    <div
      className={cn("min-h-screen bg-slate-50 text-slate-900", dark && "theme-dark")}
      style={{ "--panel-left": collapsed ? "100px" : "16rem" } as CSSProperties}
    >
      <aside
        className={cn(
          "fixed inset-y-0 left-0 z-40 hidden flex-col border-r transition-[width] duration-200 lg:flex",
          darkSidebar ? "border-[#1e293b] bg-[#0f172a]" : "border-slate-200 bg-white",
          collapsed ? "w-[100px]" : "w-64",
        )}
      >
        <div className={cn("flex h-16 shrink-0 items-center", collapsed ? "justify-center" : "px-5")}>
          <Brand href={homeHref} compact={collapsed} tone={darkSidebar ? "light" : "dark"} />
        </div>
        <div className="no-scrollbar flex-1 overflow-y-auto pb-6 pt-5">
          <NavItems items={navItems} collapsed={collapsed} dark={darkSidebar} />
        </div>
        <div className={cn("border-t px-3 pt-3", darkSidebar ? "border-[rgba(255,255,255,0.15)]" : "border-slate-200")}>
          <Tooltip label="Expand sidebar" enabled={collapsed}>
          <button
            type="button"
            aria-label={collapsed ? "Expand sidebar" : "Collapse sidebar"}
            aria-pressed={collapsed}
            onClick={() => setSidebar(collapsed ? "open" : "collapsed")}
            className={cn(
              "flex items-center rounded-lg text-sm font-medium transition-colors",
              darkSidebar ? itemIdleDark : itemIdle,
              collapsed ? "h-10 w-10 justify-center" : "w-full gap-3 px-3 py-2.5",
            )}
          >
            {collapsed ? (
              <ChevronsRight className="h-5 w-5" />
            ) : (
              <>
                <ChevronsLeft className="h-5 w-5" />
                Collapse
              </>
            )}
          </button>
          </Tooltip>
        </div>
        <AccountMenu account={account} collapsed={collapsed} theme={theme} onThemeChange={setTheme} dark={darkSidebar} />
      </aside>

      <AnimatePresence>
        {mobileOpen ? (
          <div className="fixed inset-0 z-50 lg:hidden">
            <motion.button
              type="button"
              aria-label="Close menu"
              onClick={() => setMobileOpen(false)}
              className="absolute inset-0 bg-black/40"
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              transition={{ duration: 0.2 }}
            />
            <motion.aside
              className="relative flex h-full w-72 max-w-[85%] flex-col border-r border-slate-200 bg-white"
              initial={{ x: "-100%" }}
              animate={{ x: 0 }}
              exit={{ x: "-100%" }}
              transition={{ duration: 0.26, ease: [0.16, 1, 0.3, 1] }}
            >
              <div className="flex h-16 items-center justify-between px-5">
                <Brand href={homeHref} />
                <button
                  type="button"
                  aria-label="Close menu"
                  onClick={() => setMobileOpen(false)}
                  className={iconButton}
                >
                  <X className="h-5 w-5" />
                </button>
              </div>
              <div className="no-scrollbar flex-1 overflow-y-auto pb-6" onClick={() => setMobileOpen(false)}>
                <NavItems items={navItems} collapsed={false} />
              </div>
              <AccountMenu account={account} collapsed={false} theme={theme} onThemeChange={setTheme} />
            </motion.aside>
          </div>
        ) : null}
      </AnimatePresence>

      <div className={cn("transition-[padding] duration-200", collapsed ? "lg:pl-[100px]" : "lg:pl-64")}>
        {impersonating ? <ImpersonationBanner info={impersonating} /> : null}
        <header
          style={impersonating ? { top: "2.25rem" } : undefined}
          className="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white px-6"
        >
          <div className="flex min-w-0 items-center gap-2">
            <button
              type="button"
              aria-label="Open menu"
              onClick={() => setMobileOpen(true)}
              className={cn(iconButton, "lg:hidden")}
            >
              <Menu className="h-5 w-5" />
            </button>
            {resume && !resumeHere && !pathname.startsWith("/dashboard/prescriptions/write") ? (
              <Link
                href={resume}
                className="flex h-9 shrink-0 items-center gap-1.5 rounded-md border border-brand-600 px-3 text-sm font-medium text-brand-700 hover:bg-brand-50"
              >
                <ArrowLeft className="h-4 w-4" />
                <span className="hidden sm:inline">Back to prescription</span>
              </Link>
            ) : null}
            <div id={PANEL_TITLE_SLOT} className="flex min-w-0 items-center gap-6" />
          </div>
          <div className="flex shrink-0 items-center gap-2">
            <div id={PANEL_ACTIONS_SLOT} className="flex shrink-0 items-center gap-2" />
            {status}
            {notifications ? <NotificationBell config={notifications} /> : null}
          </div>
        </header>
        <motion.main
          key={pathname}
          className="panel-main w-full p-6"
          initial={{ opacity: 0, y: 10 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.28, ease: [0.16, 1, 0.3, 1] }}
        >
          {children}
        </motion.main>
      </div>
    </div>
    </MotionConfig>
  );
}
