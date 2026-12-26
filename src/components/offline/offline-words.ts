import type { SyncState } from "@/offline/sync";

export type Look = "good" | "busy" | "offline" | "problem";

const changes = (count: number) => `${count} ${count === 1 ? "change" : "changes"}`;

/** What the line on every page says. */
export function offlineWords(sync: SyncState): { text: string; look: Look } {
  if (sync.signedOut) return { text: "Signed out", look: "problem" };
  if (sync.ready && sync.needsConnection) return { text: "Connect to the internet", look: "problem" };
  if (sync.moved.length > 0) return { text: `${sync.moved.length} ${sync.moved.length === 1 ? "serial" : "serials"} changed`, look: "problem" };
  if (sync.problems > 0) return { text: `${changes(sync.problems)} ${sync.problems === 1 ? "needs" : "need"} you`, look: "problem" };
  if (!sync.online) return { text: sync.waiting > 0 ? `Offline, ${changes(sync.waiting)} waiting` : "Offline", look: "offline" };
  if (sync.error) return { text: "Could not sync", look: "problem" };
  if (sync.ready) return sync.waiting > 0 ? { text: `Sending ${changes(sync.waiting)}`, look: "busy" } : { text: "All saved", look: "good" };
  if (sync.step === "medicines") return { text: sync.done > 0 ? `Getting ready: ${sync.done.toLocaleString()} medicines` : "Getting ready", look: "busy" };
  if (sync.step === "records" && sync.total > 0) return { text: `Getting ready: ${Math.min(100, Math.floor((sync.done * 100) / sync.total))}%`, look: "busy" };
  return { text: "Getting ready", look: "busy" };
}
