"use client";

import { useSyncExternalStore } from "react";

const KEY = "rx-resume";
const EVENT = "rx-resume-change";

function subscribe(callback: () => void) {
  window.addEventListener(EVENT, callback);

  return () => window.removeEventListener(EVENT, callback);
}

function read(): string | null {
  try {
    return window.sessionStorage.getItem(KEY);
  } catch {
    return null;
  }
}

export function setResumePath(path: string | null) {
  try {
    if (path) window.sessionStorage.setItem(KEY, path);
    else window.sessionStorage.removeItem(KEY);
  } catch {
    return;
  }
  window.dispatchEvent(new Event(EVENT));
}

export function useResumePath() {
  return useSyncExternalStore(subscribe, read, () => null);
}

const PENDING_KEY = "rx-pending-template";

export type PendingTemplate = { id: number; mode: "merge" | "replace" };

export function setPendingTemplate(pending: PendingTemplate) {
  try {
    window.sessionStorage.setItem(PENDING_KEY, JSON.stringify(pending));
  } catch {
    return;
  }
}

export function takePendingTemplate(): PendingTemplate | null {
  try {
    const raw = window.sessionStorage.getItem(PENDING_KEY);
    window.sessionStorage.removeItem(PENDING_KEY);
    const value = raw ? (JSON.parse(raw) as Partial<PendingTemplate>) : null;

    return value && typeof value.id === "number" && (value.mode === "merge" || value.mode === "replace")
      ? { id: value.id, mode: value.mode }
      : null;
  } catch {
    return null;
  }
}
