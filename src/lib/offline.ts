import { useSyncExternalStore } from "react";
import type { ChangeRow } from "@/offline/changes";
import type { MovedSerial } from "@/offline/data";
import { OFF, type SyncState } from "@/offline/sync";

/** The person who turned offline use on in this browser. It stays on for them when they sign in again. */
const KEY = "docora-offline";
const NAME = "docora-offline";
const EVERY = 60_000;
const PATIENCE = 60_000;

let state: SyncState = OFF;
/** Null until the worker told how things are, so the panel does not show the wrong switch for a moment. */
let isKnown = false;
let user: number | null = null;
/** The front desk of a clinic, whose browser keeps other things than a doctor's. */
let isClinic = false;
let startedFor: number | null = null;
let stop: (() => void) | null = null;
const listeners = new Set<() => void>();

function set(next: SyncState) {
  state = next;
  isKnown = true;
  listeners.forEach((listener) => listener());
}

const subscribe = (listener: () => void) => {
  listeners.add(listener);
  return () => listeners.delete(listener);
};

/** How offline use stands in this browser. */
export const useOffline = (): SyncState => useSyncExternalStore(subscribe, () => state, () => OFF);
export const useOfflineKnown = (): boolean => useSyncExternalStore(subscribe, () => isKnown, () => false);

/** Why this browser cannot work offline, or null. */
export function offlineProblem(): string | null {
  if (!window.isSecureContext) return "Offline use needs a secure address (https). Open Docora with https:// and try again.";
  if (!("serviceWorker" in navigator) || !("indexedDB" in window) || !("locks" in navigator)) {
    return "This browser cannot work offline. Use a new version of Chrome, Edge or Safari, and not a private window.";
  }
  return null;
}

/** "Chrome on Windows" */
function browserName(): string {
  const agent = navigator.userAgent;
  const browser = /Edg\//.test(agent) ? "Edge" : /OPR\//.test(agent) ? "Opera" : /Firefox\//.test(agent) ? "Firefox" : /Chrome\//.test(agent) ? "Chrome" : /Safari\//.test(agent) ? "Safari" : "Browser";
  const system = /Windows/.test(agent) ? "Windows" : /Android/.test(agent) ? "Android" : /iPhone|iPad/.test(agent) ? "iPhone or iPad" : /Mac OS/.test(agent) ? "Mac" : /Linux/.test(agent) ? "Linux" : "computer";
  return `${browser} on ${system}`;
}

const device = () => ({ name: browserName(), version: "web" });

async function send<T = unknown>(name: string, message: Record<string, unknown> = {}): Promise<T> {
  const { active } = await navigator.serviceWorker.ready;
  return new Promise((resolve, reject) => {
    const { port1, port2 } = new MessageChannel();
    // The browser may end the worker at any time. What it was doing goes on with the next message.
    const timer = window.setTimeout(() => reject(new Error("This is taking too long. Try again.")), PATIENCE);
    port1.onmessage = ({ data }) => {
      window.clearTimeout(timer);
      set(data.state);
      if (data.error) reject(new Error(data.error));
      else resolve(data.result);
    };
    active?.postMessage({ to: NAME, name, ...message }, [port2]);
  });
}

/** A new version of the website's worker waits until nothing is left to send in the old one. */
async function update(registration: ServiceWorkerRegistration) {
  if (registration.waiting && registration.active && (await send<boolean>("mayReplace"))) registration.waiting?.postMessage({ to: NAME, name: "replace" });
}

async function connect(owner: number): Promise<ServiceWorkerRegistration> {
  const registration = await navigator.serviceWorker.register("/sw.js", { type: "module", scope: "/" });
  if (stop) return registration;

  const onMessage = ({ data }: MessageEvent) => {
    if (data?.from === NAME) set(data.state);
  };
  const ping = (now: boolean) => {
    if (user !== owner) return;
    void send("ping", { now }).catch(() => undefined);
    void update(registration).catch(() => undefined);
  };
  const online = () => ping(true);
  const offline = () => void send("offline").catch(() => undefined);
  const visible = () => {
    if (document.visibilityState === "visible") ping(false);
  };
  const newer = () => void send("state").catch(() => undefined);
  navigator.serviceWorker.addEventListener("message", onMessage);
  navigator.serviceWorker.addEventListener("controllerchange", newer);
  window.addEventListener("online", online);
  window.addEventListener("offline", offline);
  document.addEventListener("visibilitychange", visible);
  const timer = window.setInterval(visible, EVERY);
  stop = () => {
    navigator.serviceWorker.removeEventListener("message", onMessage);
    navigator.serviceWorker.removeEventListener("controllerchange", newer);
    window.removeEventListener("online", online);
    window.removeEventListener("offline", offline);
    document.removeEventListener("visibilitychange", visible);
    window.clearInterval(timer);
    stop = null;
  };
  return registration;
}

/** Called by the panel with the person who is signed in. Does nothing where offline use was not turned on. */
export async function startOffline(owner: number, clinic = false): Promise<void> {
  user = owner;
  isClinic = clinic;
  if (startedFor === owner) return;
  startedFor = owner;
  if (offlineProblem()) return set(OFF);
  const kept = localStorage.getItem(KEY);
  if (kept === null && !(await navigator.serviceWorker.getRegistration("/"))) return set(OFF);
  const registration = await connect(owner);
  if (kept === String(owner) && !(await send<boolean>("resume", { user: owner, device: device(), clinic: isClinic }))) return localStorage.removeItem(KEY);
  await send("ping", { now: true });
  await update(registration);
}

/** Resolves to false when the browser may delete the data by itself. */
export async function turnOnOffline(owner: number): Promise<boolean> {
  user = owner;
  await connect(owner);
  await send("turnOn", { user: owner, device: device(), clinic: isClinic });
  localStorage.setItem(KEY, String(owner));
  return isLasting(true);
}

export async function isLasting(request = false): Promise<boolean> {
  const { storage } = navigator;
  if (!storage?.persisted) return false;
  return (await storage.persisted()) || (request && (await storage.persist()));
}

/** Tries to send everything first. Resolves to how much is still here. */
export async function sendAll(): Promise<number> {
  await send("sync");
  return state.waiting;
}

/** Erases this browser's data. The next sign-in of the same person downloads it again. */
export const leaveOffline = () => send("leave");

export async function turnOffOffline(): Promise<void> {
  await send("leave");
  localStorage.removeItem(KEY);
  stop?.();
  await (await navigator.serviceWorker.getRegistration("/"))?.unregister();
}

export const syncNow = () => send("sync");
export const waitingChanges = () => send<ChangeRow[]>("changes");
export const keepMine = (seq: number) => send("keepMine", { seq });
export const takeServers = (seq: number) => send("useServers", { seq });
export const discardChange = (seq: number) => send("discard", { seq });
export const toldPatient = (moved: MovedSerial) => send("told", { moved });
