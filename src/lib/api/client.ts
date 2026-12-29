/** Language the app sends to the backend (Accept-Language): the saved choice, English by default. */
export function appLocale(): string {
  const saved = document.cookie.match(/(?:^|; )locale=([^;]*)/)?.[1];
  return saved === "en" || saved === "bn" ? saved : "en";
}

type Query = Record<string, string | number | boolean | null | undefined>;

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
    public readonly errors: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = "ApiError";
  }
}

const camelKey = (key: string) => key.replace(/_([a-z0-9])/g, (_, c: string) => c.toUpperCase());
const snakeKey = (key: string) => key.replace(/[A-Z]/g, (c) => `_${c.toLowerCase()}`);

/**
 * What is written on a prescription or template is saved under the app's own key names (`bodyMetrics`, but `weight_unit`
 * and `custom_ab12cd34`). Renaming anything inside it makes the app miss the field and show its default instead.
 */
const VERBATIM_KEY = "content";

function convert(value: unknown, fn: (key: string) => string): unknown {
  if (Array.isArray(value)) return value.map((item) => convert(item, fn));
  if (value && typeof value === "object") {
    return Object.fromEntries(Object.entries(value).map(([key, item]) => [fn(key), key === VERBATIM_KEY ? item : convert(item, fn)]));
  }
  return value;
}

export const camel = <T,>(value: unknown) => convert(value, camelKey) as T;
export const snake = <T = unknown,>(value: unknown) => convert(value, snakeKey) as T;

export const snakeTop = (value: Record<string, unknown>) =>
  Object.fromEntries(Object.entries(value).map(([key, item]) => [snakeKey(key), item]));

function xsrf() {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  return match ? decodeURIComponent(match[1]) : "";
}

export async function api<T>(
  path: string,
  options: { method?: "GET" | "POST" | "PUT" | "PATCH" | "DELETE"; query?: Query; body?: unknown; raw?: boolean } = {},
): Promise<T> {
  const { method = "GET", query, body, raw = false } = options;
  const url = new URL(path.startsWith("/") ? path : `/api/v1/${path}`, window.location.origin);

  Object.entries(query ?? {}).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== "") url.searchParams.set(key, String(value));
  });

  const response = await fetch(url, {
    method,
    credentials: "same-origin",
    headers: {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      "X-XSRF-TOKEN": xsrf(),
      "Accept-Language": appLocale(),
      ...(body === undefined ? {} : { "Content-Type": "application/json" }),
    },
    body: body === undefined ? undefined : JSON.stringify(raw ? body : snake(body)),
  });

  if (!response.ok) {
    const payload = await response.json().catch(() => null);
    throw new ApiError(response.status, payload?.message ?? response.statusText, payload?.errors ?? {});
  }

  if (response.status === 204) return undefined as T;

  const payload = await response.json();
  return (raw ? payload : camel(payload)) as T;
}

export async function upload<T>(path: string, body: FormData): Promise<T> {
  const response = await fetch(path, {
    method: "POST",
    credentials: "same-origin",
    headers: {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      "X-XSRF-TOKEN": xsrf(),
      "Accept-Language": appLocale(),
    },
    body,
  });
  const payload = await response.json().catch(() => null);
  if (!response.ok) throw new ApiError(response.status, payload?.message ?? response.statusText, payload?.errors ?? {});

  return payload as T;
}

export async function submitForm(path: string, method: "POST" | "PUT" | "PATCH", body: FormData): Promise<void> {
  const response = await fetch(path, {
    method,
    credentials: "same-origin",
    redirect: "manual",
    headers: {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      "X-XSRF-TOKEN": xsrf(),
      "Accept-Language": appLocale(),
    },
    body,
  });

  if (response.type === "opaqueredirect" || response.ok) return;

  const payload = await response.json().catch(() => null);
  throw new ApiError(response.status, payload?.message ?? response.statusText, payload?.errors ?? {});
}

export async function submit(
  path: string,
  method: "POST" | "PUT" | "PATCH" | "DELETE",
  body?: unknown,
): Promise<void> {
  const response = await fetch(path, {
    method,
    credentials: "same-origin",
    redirect: "manual",
    headers: {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      "X-XSRF-TOKEN": xsrf(),
      "Accept-Language": appLocale(),
      ...(body === undefined ? {} : { "Content-Type": "application/json" }),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  if (response.type === "opaqueredirect" || response.ok) return;

  const payload = await response.json().catch(() => null);
  throw new ApiError(response.status, payload?.message ?? response.statusText, payload?.errors ?? {});
}
