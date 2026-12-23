import { router } from "@inertiajs/react";
import { useCallback, useEffect, useRef, useState } from "react";
import { toast } from "sonner";
import { api } from "@/lib/api/client";
import { listen } from "@/lib/realtime";
import type { NotificationBellConfig, NotificationFeed } from "@/types/notification";

const FALLBACK_MS = 60000;

function announce(feed: NotificationFeed, known: Set<string>) {
  const fresh = feed.items.filter((item) => !item.read && !known.has(item.id));

  if (fresh.length === 1) {
    const [item] = fresh;
    toast.info(`New appointment: ${item.patientName}`, {
      description: item.chamberName,
      action: { label: "Open", onClick: () => router.visit(item.url) },
    });
  } else if (fresh.length > 1) {
    toast.info(`${fresh.length} new appointments`);
  }
}

/** The bell's notifications, kept live over Reverb and by a slow check while that connection is down. */
export function useNotifications({ channel, realtime }: NotificationBellConfig) {
  const [feed, setFeed] = useState<NotificationFeed | null>(null);
  const known = useRef<Set<string> | null>(null);
  const latestRequest = useRef(0);

  const refresh = useCallback(async () => {
    const request = ++latestRequest.current;
    const next = await api<{ data: NotificationFeed }>("/notifications").catch(() => null);

    if (!next || request !== latestRequest.current) return;

    if (known.current) announce(next.data, known.current);
    known.current = new Set([...(known.current ?? []), ...next.data.items.map((item) => item.id)]);
    setFeed(next.data);
  }, []);

  const { key, host, port, tls } = realtime ?? {};

  useEffect(() => {
    let connected = false;
    const refreshIfVisible = () => {
      if (document.visibilityState === "visible") void refresh();
    };

    void refresh();
    const timer = window.setInterval(() => {
      if (!connected) refreshIfVisible();
    }, FALLBACK_MS);
    document.addEventListener("visibilitychange", refreshIfVisible);

    const stop =
      key && host && port
        ? listen({ key, host, port, tls: Boolean(tls) }, channel, {
            event: "notifications.changed",
            onEvent: () => void refresh(),
            onConnectionChange: (now) => {
              connected = now;
              if (now) void refresh();
            },
          })
        : () => undefined;

    return () => {
      window.clearInterval(timer);
      document.removeEventListener("visibilitychange", refreshIfVisible);
      stop();
    };
  }, [channel, key, host, port, tls, refresh]);

  const mark = useCallback(
    async (path: string, isMarked: (id: string) => boolean, unread: (count: number) => number) => {
      latestRequest.current++;
      setFeed((current) =>
        current && { items: current.items.map((item) => (isMarked(item.id) ? { ...item, read: true } : item)), unread: unread(current.unread) },
      );
      await api(path, { method: "POST" }).catch(() => undefined);
      void refresh();
    },
    [refresh],
  );

  const markRead = (id: string) => mark(`/notifications/${id}/read`, (other) => other === id, (count) => Math.max(0, count - 1));
  const markAllRead = () => mark("/notifications/read-all", () => true, () => 0);

  return { feed, markRead, markAllRead };
}
