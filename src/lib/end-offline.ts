/**
 * The website once kept a copy of its data in the browser for work without internet. A browser that still has one sends
 * what is left in it and then deletes it. Can go when no computer of a browser is left on the Devices pages.
 */
const NAME = "docora-offline";
const PATIENCE = 60_000;

/** Work that the server did not accept, in the old copy's own words. */
export interface UnsentWork {
  seq: number;
  title: string;
  message: string | null;
  parts: { label: string; mine: string }[];
}

interface Answer<T> {
  result?: T;
  error?: string;
  state: { on: boolean; waiting: number };
}

async function oldCopy(): Promise<ServiceWorkerRegistration | null> {
  if (!("serviceWorker" in navigator)) return null;
  return (await navigator.serviceWorker.getRegistration("/")) ?? null;
}

function ask<T = unknown>(worker: ServiceWorker, name: string): Promise<Answer<T>> {
  return new Promise((resolve, reject) => {
    const { port1, port2 } = new MessageChannel();
    const timer = window.setTimeout(() => reject(new Error("The old copy did not answer.")), PATIENCE);
    port1.onmessage = ({ data }: MessageEvent<Answer<T>>) => {
      window.clearTimeout(timer);
      if (data.error) reject(new Error(data.error));
      else resolve(data);
    };
    worker.postMessage({ to: NAME, name }, [port2]);
  });
}

/** Sends what is left, and deletes the copy when nothing is. Resolves to what stays because it was not accepted. */
export async function endOffline(): Promise<UnsentWork[]> {
  const copy = await oldCopy();
  if (!copy) return [];
  if (copy.active) {
    const { state } = await ask(copy.active, "sync");
    if (state.on && state.waiting > 0) {
      const rows = (await ask<(UnsentWork & { state: string })[]>(copy.active, "changes")).result ?? [];
      // The rest only waits for the internet, so the next page tries again.
      return rows.filter((row) => row.state !== "waiting");
    }
  }
  await forgetOffline();
  return [];
}

/** Deletes the copy with everything in it. */
export async function forgetOffline(): Promise<void> {
  const copy = await oldCopy();
  if (!copy) return;
  if (copy.active) await ask(copy.active, "leave");
  await copy.unregister();
  localStorage.removeItem(NAME);
}
