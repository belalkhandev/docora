"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { AnimatePresence, motion } from "framer-motion";
import { Bell } from "lucide-react";
import { useNotifications } from "@/lib/use-notifications";
import { capitalize, cn, formatDay } from "@/lib/utils";
import type { NotificationBellConfig } from "@/types/notification";

function timeAgo(value: string) {
  const minutes = Math.floor((Date.now() - new Date(value).getTime()) / 60000);

  if (minutes < 1) return "Just now";
  if (minutes < 60) return `${minutes} min ago`;
  if (minutes < 1440) return `${Math.floor(minutes / 60)} hr ago`;
  if (minutes < 2880) return "Yesterday";
  return `${Math.floor(minutes / 1440)} days ago`;
}

export function NotificationBell({ config }: { config: NotificationBellConfig }) {
  const { feed, markRead, markAllRead } = useNotifications(config);
  const [open, setOpen] = useState(false);
  const unread = feed?.unread ?? 0;

  useEffect(() => {
    if (!open) return;
    const close = (event: KeyboardEvent) => {
      if (event.key === "Escape") setOpen(false);
    };
    window.addEventListener("keydown", close);
    return () => window.removeEventListener("keydown", close);
  }, [open]);

  return (
    <div className="relative">
      <button
        type="button"
        onClick={() => setOpen(!open)}
        aria-haspopup="dialog"
        aria-expanded={open}
        aria-label={unread > 0 ? `Notifications, ${unread} unread` : "Notifications"}
        className={cn(
          "relative flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900",
          open && "bg-slate-100 text-slate-900",
        )}
      >
        <Bell className="h-5 w-5" />
        {unread > 0 ? (
          <span className="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#E11D48] px-1 text-[10px] font-bold text-white">
            {unread > 99 ? "99+" : unread}
          </span>
        ) : null}
      </button>

      <AnimatePresence>
        {open ? (
          <>
            <button
              type="button"
              aria-label="Close notifications"
              onClick={() => setOpen(false)}
              className="fixed inset-0 z-40 cursor-default"
            />
            <motion.div
              role="dialog"
              aria-label="Notifications"
              initial={{ opacity: 0, y: -8, scale: 0.97 }}
              animate={{ opacity: 1, y: 0, scale: 1 }}
              exit={{ opacity: 0, y: -8, scale: 0.97 }}
              transition={{ duration: 0.16, ease: "easeOut" }}
              style={{ transformOrigin: "top right" }}
              className="absolute right-0 top-full z-50 mt-2 flex max-h-[min(32rem,calc(100vh-6rem))] w-[22rem] max-w-[calc(100vw-3rem)] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl"
            >
              <div className="flex h-12 shrink-0 items-center justify-between border-b border-slate-100 px-4">
                <p className="text-sm font-bold text-slate-900">Notifications</p>
                {unread > 0 ? (
                  <button
                    type="button"
                    onClick={() => void markAllRead()}
                    className="rounded-md px-2 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-50"
                  >
                    Mark all read
                  </button>
                ) : null}
              </div>

              {feed && feed.items.length > 0 ? (
                <ul className="flex-1 divide-y divide-slate-100 overflow-y-auto">
                  {feed.items.map((item) => (
                    <li key={item.id}>
                      <Link
                        href={item.url}
                        onClick={() => {
                          setOpen(false);
                          if (!item.read) void markRead(item.id);
                        }}
                        className="flex gap-3 px-4 py-3 hover:bg-slate-50"
                      >
                        <span aria-hidden className={cn("mt-1.5 h-2 w-2 shrink-0 rounded-full", item.read ? "bg-transparent" : "bg-brand-600")} />
                        <span className="min-w-0 flex-1">
                          <span className="flex items-baseline justify-between gap-3">
                            <span className={cn("truncate text-sm text-slate-900", item.read ? "font-medium" : "font-bold")}>
                              {item.patientName}
                              {item.read ? null : <span className="sr-only"> (unread)</span>}
                            </span>
                            <span className="shrink-0 text-xs text-slate-500">{timeAgo(item.createdAt)}</span>
                          </span>
                          {item.doctorName ? <span className="block truncate text-xs text-slate-600">{item.doctorName}</span> : null}
                          <span className="block truncate text-xs text-slate-500">
                            {item.chamberName} · {formatDay(item.date, { weekday: "short", day: "numeric", month: "short" })} · {capitalize(item.status)}
                          </span>
                        </span>
                      </Link>
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="px-4 py-10 text-center text-sm text-slate-500">
                  {feed ? "New appointments will show up here." : "Loading…"}
                </p>
              )}

              <Link
                href={config.list_url}
                onClick={() => setOpen(false)}
                className="shrink-0 border-t border-slate-100 px-4 py-3 text-center text-sm font-semibold text-brand-700 hover:bg-slate-50"
              >
                View all appointments
              </Link>
            </motion.div>
          </>
        ) : null}
      </AnimatePresence>
    </div>
  );
}
