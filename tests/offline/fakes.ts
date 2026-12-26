import { Refusal, emptyContent, type Json } from "../../src/offline/data.ts";
import { Db } from "../../src/offline/db.ts";
import { Router, type Answer, type Asked, type Change } from "../../src/offline/router.ts";
import { SyncEngine } from "../../src/offline/sync.ts";
import { MemoryStore } from "./memory-store.ts";

interface Row {
  type: string;
  uuid: string;
  version: number;
  id: number;
  data: Json | null;
}

const API = "/api/v1/desktop";
const wall = (time: number) => new Date(time).toISOString().slice(0, 19);

/** Keeps records like the server: a list of changes to pull, and a push that takes each change id once. */
export class FakeServer {
  readonly rows = new Map<string, Row>();
  readonly feed: Json[] = [];
  readonly requests: string[] = [];
  /** What the website was asked, with the addresses and contents this browser made of them. */
  readonly site: { path: string; query?: Json; body?: Json }[] = [];
  readonly refuse = new Map<string, Json>();
  readonly drugs: Json[] = [];
  /** People the browser asks for because it had let them go. */
  strangers: Json[] = [];
  online = true;
  /** The change is saved, but the answer never arrives, as when the browser is closed in the middle. */
  loseAnswer = false;
  removed = false;
  /** What the person may see has changed, so everything has to come again. */
  reset = false;
  signedOut = false;
  /** What a front desk computer is told besides, when the browser belongs to a clinic. */
  clinic: Json | null = null;
  user = 2;
  role = "doctor";
  permissions = ["appointments.view", "appointments.book", "appointments.status", "patients.manage", "prescriptions.view", "prescriptions.draft", "stats.view"];
  private readonly done = new Map<string, Json>();
  private readonly aliases = new Map<string, string>();
  private nextId = 100;
  private readonly now: () => number;

  constructor(now: () => number) {
    this.now = now;
  }

  all(type: string): (Row & { data: Json })[] {
    return [...this.rows.values()].filter((row): row is Row & { data: Json } => row.type === type && row.data !== null);
  }

  /** Saves something as the website would. */
  put(type: string, data: Json, uuid: string = crypto.randomUUID()): Row {
    const old = this.rows.get(`${type} ${uuid}`);
    const now = `${wall(this.now())}+00:00`;
    return this.keep({ type, uuid, version: (old?.version ?? 0) + 1, id: old?.id ?? this.nextId++, data: { created_at: now, ...old?.data, ...data, uuid, updated_at: now } });
  }

  private keep(row: Row): Row {
    this.rows.set(`${row.type} ${row.uuid}`, row);
    this.feed.push(this.item(row));
    return row;
  }

  item(row: Row): Json {
    return { type: row.type, uuid: row.uuid, operation: row.data ? "upsert" : "delete", version: row.version, online_id: row.id, data: row.data };
  }

  private result(id: string, status: string, row: Row): Json {
    return { id, type: row.type, uuid: row.uuid, status, record: row.data, version: row.version, online_id: row.id };
  }

  private push(change: Json): Json {
    const { id, type } = change;
    const known = this.done.get(id);
    if (known) return { ...known, repeated: true };
    const refusal = this.refuse.get(type);
    if (refusal) {
      this.refuse.delete(type);
      return { id, type, uuid: change.uuid, ...refusal };
    }
    let uuid: string = change.uuid;
    let data: Json = { ...change.data };
    for (const [field, parent] of [["patient_uuid", "patient"], ["appointment_uuid", "appointment"]]) {
      if (!data[field]) continue;
      data[field] = this.aliases.get(data[field]) ?? data[field];
      if (!this.rows.has(`${parent} ${data[field]}`)) return { id, type, uuid, status: "rejected", code: "missing", message: "Missing." };
    }
    const old = this.rows.get(`${type} ${uuid}`);
    if (old && change.base_version !== undefined && change.base_version !== old.version) return this.result(id, "conflict", old);
    const answer = (row: Row) => {
      const result = this.result(id, "applied", row);
      this.done.set(id, result);
      return result;
    };
    if (change.operation === "delete" && old) return answer(this.keep({ ...old, version: old.version + 1, data: null }));
    if (type === "patient_bill" && !old) data = { ...data, number: `B-${String(this.all("patient_bill").length + 1).padStart(5, "0")}` };
    if (type === "patient" && !old) {
      const same = this.all("patient").find((row) => row.data.phone === data.phone && row.data.name === data.name);
      if (same) {
        this.aliases.set(uuid, same.uuid);
        uuid = same.uuid;
        // What was typed offline only fills gaps.
        data = Object.fromEntries(Object.entries(data).filter(([key]) => same.data[key] === null || same.data[key] === undefined));
      }
    }
    if (type === "appointment" && data.status === "confirmed" && this.all("appointment").some((row) => row.uuid !== uuid && row.data.serial === data.serial)) {
      data.serial = this.all("appointment").length + 1;
    }
    if (type === "prescription" && data.status === "finalized" && this.rows.has(`appointment ${data.appointment_uuid}`)) this.put("appointment", { status: "completed" }, data.appointment_uuid);
    return answer(this.put(type, data, uuid));
  }

  chambers: Json[] | null = null;

  private profile(): Json {
    return {
      user: { id: this.user, name: "Dr. Tahmina Akter", role: this.role },
      doctor: { id: 1, name: "Dr. Tahmina Akter" },
      permissions: this.permissions,
      chambers: this.chambers ?? [
        {
          id: 1,
          name: "Shapla Heart Centre",
          address: "Road 4",
          phone: "01700000000",
          area: { name: "Dhanmondi", city: "Dhaka" },
          is_active: true,
          slot_minutes: 10,
          daily_limit: 40,
          advance_days: 7,
          schedule: ["monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday"].map((day) => ({ day, is_open: true, opens_at: "00:00", closes_at: "23:59", sessions: [] })),
        },
      ],
      pad: { doctor: { name: "Dr. Tahmina Akter", signature: "data:image/png;base64,AA==" }, letterheads: {} },
      packs: [],
      medicine_organizations: { names: { 5: "Square" }, first: [5] },
      ...this.clinic,
    };
  }

  private respond(route: string, query: Json, body: Json): unknown {
    if (route === `POST ${API}/devices`) return { device: { uid: body.device.uid, code: "7K4M" }, head: this.feed.length, offline_days: 7, ...this.profile() };
    if (route === `GET ${API}/profile`) return this.profile();
    if (route === `GET ${API}/sync/pull`) {
      if (this.reset) {
        this.reset = false;
        return { changes: [], cursor: 0, has_more: false, reset: true };
      }
      const changes = this.feed.slice(query.cursor, query.cursor + query.limit);
      const cursor = query.cursor + changes.length;
      return { changes, cursor, has_more: cursor < this.feed.length, reset: false };
    }
    if (route === `GET ${API}/sync/patients`) return { changes: this.strangers };
    if (route === `POST ${API}/sync/push`) return { results: body.changes.map((change: Json) => this.push(change)) };
    if (route === `POST ${API}/sync/status`) return { server_time: `${wall(this.now() + 6 * 3_600_000)}+06:00`, offline_days: 7, takes_bookings: this.clinic?.takes_bookings };
    if (route === "GET /api/v1/doctor/rx/settings") return { layout: {}, print: {}, presets: {} };
    if (route === "GET /api/v1/doctor/rx/specialty") return { packs: [], findings: {} };
    if (route === `GET ${API}/bootstrap/drugs`) return { rows: this.drugs, next_after: null };
    if (route.startsWith(`GET ${API}/bootstrap/`)) return { rows: [], next_after: null };
    if (route.startsWith(`GET ${API}/devices/`)) return { removed: this.removed };
    return {};
  }

  ask = async (method: string, path: string, { query = {}, body = {} }: { query?: Json; body?: Json } = {}): Promise<Json> => {
    if (!this.online) throw new Refusal(0, "offline");
    const route = `${method} ${path}`;
    this.requests.push(route);
    if ((this.signedOut || this.removed) && !path.startsWith(`${API}/devices/`)) throw new Refusal(401, "Unauthenticated.");
    const answer = structuredClone(this.respond(this.clinic ? route.replace("/desktop/clinic/", "/desktop/") : route, query, structuredClone(body)));
    if (this.loseAnswer && path.endsWith("/push")) {
      this.loseAnswer = false;
      throw new Refusal(0, "closed");
    }
    return { data: answer };
  };
}

/** One browser with its own database, and a clock that can be moved. */
export class Browser {
  readonly server: FakeServer;
  readonly store: MemoryStore;
  time: { now: number };
  engine!: SyncEngine;
  router!: Router;

  constructor(server: FakeServer, time: { now: number }) {
    this.server = server;
    this.time = time;
    this.store = new MemoryStore();
  }

  /** As after the browser was closed and opened: only the database is left. */
  async restart(): Promise<void> {
    this.engine = new SyncEngine(new Db(this.store), this.server.ask, () => this.time.now);
    this.router = new Router(this.engine);
    this.router.desk.site = "https://docora.test";
    await this.engine.open();
  }

  async goOffline(): Promise<void> {
    this.server.online = false;
    await this.engine.sync();
  }

  async goOnline(): Promise<void> {
    this.server.online = true;
    await this.engine.sync();
  }

  ask(method: string, address: string, body: Json = {}): Promise<Answer<string>> {
    const url = new URL(address, "https://docora.test");
    const asked: Asked = { method, path: url.pathname, query: Object.fromEntries(url.searchParams), body };
    return this.router.answer(asked, async (change: Change = {}) => {
      if (!this.server.online) throw new Refusal(0, "offline");
      this.server.site.push({ path: change.path ?? asked.path, query: change.query, body: change.body });
      return "server";
    });
  }

  /** What this browser itself answered. */
  async json(method: string, address: string, body: Json = {}): Promise<Json> {
    const answer = await this.ask(method, address, body);
    if (answer.is === "empty") return {};
    if (answer.is !== "json") throw new Error(`${address} was answered with ${answer.is}`);
    if (answer.status >= 400) throw Object.assign(new Error((answer.body as Json).message), { status: answer.status, ...(answer.body as Json) });
    return (answer.body as Json).data;
  }

  async page(address: string): Promise<Json & { component: string }> {
    const answer = await this.ask("GET", address);
    if (answer.is === "redirect") return this.page(answer.to);
    if (answer.is !== "page") throw new Error(`${address} was answered with ${answer.is}`);
    return { ...answer.page.props, component: answer.page.component };
  }
}

export const napa = { name: "Napa 500 mg", generic: "Paracetamol", steps: [{ frequency: "1+0+1", instruction: "After meal", duration: "5 days" }], note: "" };

export const written = (extra: Json = {}): Json => ({ ...emptyContent(), medicines: [napa], ...extra });

export const drug = (id: number, brand: string, strength: string, { generic = "Paracetamol", organization = null as number | null, classes = [] as string[] } = {}): Json => ({
  id,
  uuid: `drug-${id}`,
  brand,
  generic,
  form: "Tablet",
  strength,
  company: "Square",
  classes,
  organization_id: organization,
  doctor_id: null,
  is_active: true,
  display_name: `${brand} ${strength}`,
  match_key: `generic|${generic.toLowerCase()}|${strength}|tablet`,
});
