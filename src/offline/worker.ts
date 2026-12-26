/** Runs beside the website in a browser where offline use was turned on. It holds the data and answers for the server. */
import { changeRows } from "./changes.ts";
import { Refusal, type Json } from "./data.ts";
import { Db } from "./db.ts";
import { BrowserStore } from "./idb.ts";
import type { Page } from "./pages.ts";
import { Router, type Asked, type Change } from "./router.ts";
import { Shell, pageIn } from "./shell.ts";
import { SyncEngine, type Ask } from "./sync.ts";

interface WorkEvent extends Event {
  waitUntil(work: Promise<unknown>): void;
}
interface FetchEvent extends WorkEvent {
  request: Request;
  respondWith(answer: Promise<Response>): void;
}
interface Message extends WorkEvent {
  data: Json;
  ports: MessagePort[];
}
interface Worker {
  addEventListener(name: "fetch", run: (event: FetchEvent) => void): void;
  addEventListener(name: "message", run: (event: Message) => void): void;
  addEventListener(name: "activate", run: (event: WorkEvent) => void): void;
  skipWaiting(): Promise<void>;
  clients: { claim(): Promise<void>; matchAll(options?: Json): Promise<{ postMessage(message: unknown): void }[]> };
}

const worker = self as unknown as Worker;
const { origin } = location;

const DEVICE = "X-Docora-Device";
const RX = "/dashboard/rx-api/";
const PATIENCE = 45_000;
const QUIET = 25_000;
const DAY = 86_400_000;
/** What the website gives with every page. */
const SHARED = ["auth", "panel", "notifications", "locale", "routes"];

const ask: Ask = async (method, path, { query = {}, body, uid } = {}) => {
  const url = new URL(path, origin);
  for (const [key, value] of Object.entries(query)) {
    if (Array.isArray(value)) value.forEach((item) => url.searchParams.append(`${key}[]`, String(item)));
    else url.searchParams.set(key, String(value));
  }
  const answer = await within(
    fetch(url, {
      method,
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest", "Accept-Language": "en", ...(uid ? { [DEVICE]: uid } : {}), ...(body ? { "Content-Type": "application/json" } : {}) },
      body: body && JSON.stringify(body),
      cache: "no-store",
    }),
    PATIENCE,
  );
  if (answer.status === 204) return {};
  const json = await answer.json().catch(() => null);
  if (!answer.ok) throw new Refusal(answer.status, json?.message ?? answer.statusText, json?.errors ?? {});
  // Some networks answer everything with their own sign-in page.
  if (json === null) throw new Refusal(0, "offline");
  return json;
};

const engine = new SyncEngine(new Db(new BrowserStore()), ask);
const router = new Router(engine);
const shell = new Shell();
router.desk.site = origin;

let shared: Json | null = null;
/** An admin looks at a doctor's panel. Nothing is kept or answered here then. */
let isGuest = false;
/** The person works for more than one organization, and looks at another one than this browser keeps. */
const isElsewhere = () => engine.db.meta<boolean>("elsewhere") === true;
let syncedAt = 0;

engine.show = (state) => void broadcast({ state });
engine.erased = async () => {
  shared = null;
  router.forgetSession();
  await shell.clear();
};

async function broadcast(message: Json) {
  for (const client of await worker.clients.matchAll({ includeUncontrolled: true })) client.postMessage({ from: "docora-offline", ...message });
}

let started: Promise<void> | null = null;

/** Only one worker may hold the data. A new version waits here until the one before has ended. */
function start(): Promise<void> {
  started ??= (async () => {
    await new Promise<void>((resolve) => {
      const hold = () => {
        resolve();
        return new Promise<never>(() => undefined);
      };
      void navigator.locks.request("docora-offline", { signal: AbortSignal.timeout(10_000) }, hold).catch(() => navigator.locks.request("docora-offline", { steal: true }, hold).catch(() => undefined));
    });
    await Promise.all([engine.open(), shell.open()]);
    shared = engine.db.meta<Json>("shared") ?? null;
  })().catch((error) => {
    started = null;
    throw error;
  });
  return started;
}

/** Sends, receives, and keeps the files of the website up to date. */
async function sync(): Promise<void> {
  if (isGuest) return;
  shell.home = engine.home;
  await engine.sync();
  syncedAt = Date.now();
  if (!engine.answers || !engine.state.online) return;
  if (shell.version === null) await shell.refresh().catch(() => undefined);
  const at = engine.db.meta<number>("pages_at") ?? 0;
  if (Math.abs(Date.now() - at) > DAY) await keepPages().catch(() => undefined);
}

/** Opens the pages whose content cannot be worked out here, and keeps what is needed of them. */
async function keepPages() {
  const pages = [...(router.desk.isDoctor ? ["/dashboard"] : []), ...(router.desk.can("appointments.status") || !engine.isClinic ? [`${engine.home}/appointments/queue`] : [])];
  // Another organization's pages come now, so these wait for the next day.
  for (const path of isElsewhere() ? [] : pages) {
    const answer = await within(fetch(path, { headers: { Accept: "text/html" }, cache: "no-store" }), PATIENCE);
    if (answer.ok) await inspect(answer);
  }
  const letterheads = Object.values(engine.profile?.pad?.letterheads ?? {}).map((row) => (row as Json)?.logo);
  await shell.keepImages([shared?.panel?.doctor?.profilePhotoUrl, engine.profile?.pad?.doctor?.signature, engine.profile?.organization?.letterhead?.logo, ...letterheads]);
  await engine.db.change(() => engine.db.setMeta("pages_at", Date.now()));
}

// Answers

async function within<T>(answer: Promise<T>, most: number): Promise<T> {
  let timer: ReturnType<typeof setTimeout> | undefined;
  const late = new Promise<never>((_, reject) => (timer = setTimeout(() => reject(new Refusal(0, "offline")), most)));
  try {
    return await Promise.race([answer, late]);
  } catch (error) {
    // The browser says every failed request with a TypeError.
    throw error instanceof TypeError ? new Refusal(0, "offline") : error;
  } finally {
    clearTimeout(timer);
  }
}

/** Looks at every page the server gives: who is signed in, and what is worth keeping. */
async function inspect(answer: Response): Promise<void> {
  const type = answer.headers.get("Content-Type") ?? "";
  if (!type.includes("json") && !type.includes("html")) return;
  const page = pageIn(await answer.clone().text());
  if (!page) return;
  const user = page.props.auth?.user?.id;
  isGuest = Boolean(page.props.impersonating);
  if (isGuest) return;
  if (!user) return engine.ended();
  await engine.seen(user);
  if (!engine.state.on) return;
  const organization = page.props.panel?.organizations?.find((row: Json) => row.current)?.id;
  const mine = engine.profile?.organization?.id;
  const elsewhere = mine !== undefined && organization !== undefined && organization !== mine;
  if (organization !== undefined && elsewhere !== isElsewhere()) await engine.db.change(() => engine.db.setMeta("elsewhere", elsewhere || null));
  if (elsewhere) return;

  const now = Object.fromEntries(SHARED.map((key) => [key, page.props[key] ?? null]));
  if (JSON.stringify(now) !== JSON.stringify(shared)) {
    shared = now;
    await engine.db.change(() => engine.db.setMeta("shared", now));
  }
  if (engine.answers) await router.learn(page as Page);
  if (page.version && page.version !== shell.version) void shell.refresh().catch(() => undefined);
}

function offlinePage(reason?: string): Page {
  return { component: engine.isClinic ? "Org/Offline" : "Dashboard/Offline", props: reason ? { reason } : {} };
}

async function show(page: Page, url: string, request: Request): Promise<Response> {
  const isVisit = request.headers.has("X-Inertia");
  const full = {
    component: page.component,
    props: { errors: {}, flash: { success: null }, impersonating: null, ...shared, ...page.props },
    url,
    // An open page keeps its own version, so the server still sees when it is an old one.
    version: request.headers.get("X-Inertia-Version") ?? shell.version,
  };
  if (isVisit) return Response.json(full, { headers: { "X-Inertia": "true", Vary: "X-Inertia" } });
  return (await shell.write(full)) ?? Response.error();
}

/** Asks the server for the website, with this browser's name on it. */
async function forward(request: Request, asked: Asked & { url: string }, { path = asked.path, query = asked.query, body, wait = PATIENCE }: Change): Promise<Response> {
  // The page's own address where possible, because the server may read more from it than what is known here.
  const url = path === asked.path && query === asked.query ? new URL(asked.url) : new URL(path, origin);
  if (query !== asked.query || path !== asked.path) for (const [key, value] of Object.entries(query)) url.searchParams.set(key, String(value ?? ""));
  let answer: Response;
  if (request.mode === "navigate") {
    if (url.href !== request.url) return Response.redirect(url.href, 302);
    answer = await within(fetch(request), wait);
  } else {
    const headers = new Headers(request.headers);
    const uid = engine.db.meta("uid");
    if (uid) headers.set(DEVICE, uid);
    const content = asked.method === "GET" ? undefined : JSON.stringify(body ?? asked.body);
    answer = await within(fetch(url, { method: request.method, headers, body: content, credentials: "same-origin", redirect: request.redirect, referrer: request.referrer, cache: "no-store" }), wait);
  }
  if ([502, 503, 504].includes(answer.status)) throw new Refusal(0, "offline");
  if (answer.status === 401) await engine.ended();
  // A page may send an ended sign-in to the login page, which cannot be seen here.
  else if (answer.type === "opaqueredirect" && asked.method === "GET") syncedAt = 0;
  else if (asked.method === "GET" && !asked.path.startsWith(RX)) await inspect(answer);
  return answer;
}

async function answer(event: FetchEvent): Promise<Response> {
  const { request } = event;
  await start().catch(() => undefined);
  const url = new URL(request.url);
  if (!engine.state.on || isGuest) {
    const found = await fetch(request);
    if (request.mode === "navigate" || request.headers.has("X-Inertia")) await inspect(found);
    return found;
  }
  if (!engine.answers || isElsewhere()) return withoutAnswers(request);

  const content = request.method === "GET" ? "" : await request.clone().text();
  let body: Json = {};
  try {
    body = content ? JSON.parse(content) : {};
  } catch {
    return fetch(request);
  }
  const language = request.headers.get("Accept-Language");
  if (language === "en" || language === "bn") router.desk.language = language;

  let asked = { method: request.method, path: url.pathname, query: Object.fromEntries(url.searchParams), body, url: request.url };
  for (let turn = 0; turn < 5; turn++) {
    const now = asked;
    const found = await router.answer(now, (change = {}) => forward(request, now, change));
    event.waitUntil(Promise.resolve().then(() => engine.settled()));
    if (found.is === "server") return found.answer;
    if (found.is === "empty") return new Response(null, { status: 204 });
    if (found.is === "json") return Response.json(found.body, { status: found.status });
    if (found.is === "page") return show(found.page, addressOf(now), request);
    if (request.mode === "navigate") return Response.redirect(new URL(found.to, origin).href, 302);
    const next = new URL(found.to, origin);
    asked = { method: "GET", path: next.pathname, query: Object.fromEntries(next.searchParams), body: {}, url: next.href };
  }
  return show(offlinePage(), addressOf(asked), request);
}

const addressOf = ({ path, query }: Asked) => path + (Object.keys(query).length > 0 ? `?${new URLSearchParams(query)}` : "");

/** Before the first download is done, and after the sign-in ended, the website works as it does without this. */
async function withoutAnswers(request: Request): Promise<Response> {
  const isPage = request.mode === "navigate" || request.headers.has("X-Inertia");
  try {
    const found = await fetch(request);
    if (isPage) await inspect(found);
    return found;
  } catch (error) {
    engine.wentOffline();
    if (!isPage) throw error;
    const url = new URL(request.url);
    const reason = engine.state.signedOut
      ? "You were signed out. Connect to the internet and sign in again. Work that was not sent is still on this computer."
      : isElsewhere()
        ? `This computer keeps the work of ${engine.profile?.organization?.name} for offline use. Connect to the internet to go on with your other organization.`
        : "This computer has not finished getting ready for offline use. Connect to the internet to continue.";
    return show(offlinePage(reason), url.pathname + url.search, request);
  }
}

worker.addEventListener("activate", (event) => event.waitUntil(worker.clients.claim()));

worker.addEventListener("fetch", (event) => {
  const { request } = event;
  const url = new URL(request.url);
  if (url.origin !== origin) return;
  const { pathname } = url;
  if (request.method === "GET" && pathname.startsWith("/build/")) return event.respondWith(shell.file(request));
  if (request.method === "GET" && request.destination === "image") return event.respondWith(shell.image(request));

  const isPanel = /^\/(dashboard|org)(\/|$)/.test(pathname);
  const isPage = request.method === "GET" && (request.mode === "navigate" || request.headers.has("X-Inertia"));
  const isWrite = request.method !== "GET" && /^\/(dashboard\/appointments|org\/appointments|org\/bills)(\/|$)/.test(pathname);
  const isAvailability = request.method === "GET" && /^\/api\/v1\/chambers\/\d+\/availability$/.test(pathname);
  if (pathname.startsWith(RX) || isAvailability || (isPanel && (isPage || isWrite))) event.respondWith(answer(event));
});

// Messages of the pages

let background: Promise<void> = Promise.resolve();

const { records } = engine;

/** The change as it is now: it may have been sent while the person was reading. */
const lineOf = (seq: number) => records.waiting().find((change) => change.seq === seq);

async function decide(run: () => void) {
  await engine.db.change(run);
  await sync();
}

const actions: Record<string, (message: Json) => Promise<unknown>> = {
  state: async () => undefined,
  turnOn: async ({ user, device, clinic }) => {
    await engine.turnOn(user, device, clinic === true);
    background = sync();
  },
  /** The same person signed in again. False when this browser was removed meanwhile, so they have to turn it on again. */
  resume: async ({ user, device, clinic }) => {
    if (engine.state.on && engine.state.user === user) return true;
    const uid = engine.db.meta("uid");
    // The server forgets a browser that signs out, which is not the same as somebody removing it.
    if (uid && !engine.db.meta("left") && (await ask("GET", `/api/v1/desktop/devices/${uid}`)).data?.removed) return false;
    await actions.turnOn({ user, device, clinic });
    return true;
  },
  /** From every open page, each minute and when the internet is back. */
  ping: async ({ now }) => {
    if (now || Date.now() - syncedAt > QUIET) await sync();
  },
  offline: async () => engine.wentOffline(),
  sync,
  changes: async () => changeRows(records, engine.home),
  keepMine: async ({ seq }) => {
    const change = lineOf(seq);
    if (change) await decide(() => records.sendAgain(change));
  },
  useServers: async ({ seq }) => {
    const change = lineOf(seq);
    if (change) await decide(() => records.useServers(change));
  },
  discard: async ({ seq }) => {
    const change = lineOf(seq);
    if (change) await decide(() => records.discard(change.type, change.uuid));
  },
  told: async ({ moved }) => engine.told(moved),
  leave: () => engine.leave(),
  /** A new version of the website may take over when this one has nothing left to send. */
  mayReplace: async () => {
    await engine.settled();
    return engine.records.waiting().length === 0;
  },
};

worker.addEventListener("message", (event) => {
  const { data, ports } = event;
  if (data?.to !== "docora-offline") return;
  if (data.name === "replace") return event.waitUntil(worker.skipWaiting());
  const work = (async () => {
    try {
      await start();
      const result = await actions[data.name](data);
      ports[0]?.postMessage({ result, state: engine.state });
    } catch (error) {
      console.error(error);
      ports[0]?.postMessage({ error: error instanceof Error ? error.message : String(error), state: engine.state });
    }
  })();
  event.waitUntil(work.then(() => background).then(() => engine.settled()));
});
