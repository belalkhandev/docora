import { ServerClock } from "./clock.ts";
import { Refusal, isProblem, text, type Drug, type Json, type MovedSerial, type Term, type Waiting } from "./data.ts";
import type { Db } from "./db.ts";
import { PARENTS, Records } from "./records.ts";

/** Goes up when what is stored has another shape. Then everything but unsent work is downloaded again. */
export const FORMAT = 1;

const API = "/api/v1/desktop";
const PUSH_SIZE = 25;
const PULL_SIZE = 500;
const LIST_SIZE = 5000;
const ASK_SIZE = 25;
/** The server takes 60 requests a minute from one person. A prescription being written is saved every moment, so it is sent when the writing pauses. */
const PAUSE = 3_000;
const SLOW_DOWN = 25_000;
const REPORT_EVERY = 50_000;
const HOUR = 3_600_000;
const DAY = 24 * HOUR;

const TERM_SETS: Record<string, string> = {
  complaints: "complaint",
  diagnoses: "diagnosis",
  investigations: "investigation",
  advices: "advice",
  examinations: "examination",
  observations: "observation",
  instructions: "instruction",
  frequencies: "dose",
};

export type SyncStep = "off" | "medicines" | "records" | "sending" | "idle";

export interface SyncState {
  /** Offline use is turned on in this browser. */
  on: boolean;
  user: number | null;
  step: SyncStep;
  /** Everything is here, so this browser answers by itself. */
  ready: boolean;
  online: boolean;
  waiting: number;
  problems: number;
  /** How far the first download is: medicines so far, or changes of `total`. */
  done: number;
  total: number;
  /** Why the last try failed although there is internet. */
  error: string | null;
  /** Too long without internet, or a clock that cannot be right. */
  needsConnection: boolean;
  /** The sign-in ended. Nothing is shown or sent until the person signs in again. */
  signedOut: boolean;
  moved: MovedSerial[];
  /** The organization whose work this computer keeps, when it is a front desk. */
  organization: string | null;
}

export const OFF: SyncState = { on: false, user: null, step: "off", ready: false, online: true, waiting: 0, problems: 0, done: 0, total: 0, error: null, needsConnection: false, signedOut: false, moved: [], organization: null };

export interface Device {
  name: string;
  version: string;
}

/** Asks the server. Throws a `Refusal`, with status 0 when it cannot be reached. */
export type Ask = (method: string, path: string, options?: { query?: Json; body?: Json; uid?: string }) => Promise<Json>;

/** Another person signed in, or nobody, while an answer was on its way. */
class Ended extends Error {}

/** Brings what the server has to this browser and sends what was done here. One run at a time. */
export class SyncEngine {
  readonly db: Db;
  readonly clock: ServerClock;
  readonly records: Records;
  state: SyncState = OFF;
  /** Tells the pages. */
  show: (state: SyncState) => void = () => undefined;
  /** Called when the data of this browser was erased. */
  erased: () => Promise<void> = async () => undefined;

  private readonly ask: Ask;
  private readonly now: () => number;
  private run: Promise<void> | null = null;
  private again = false;
  private soon: { timer: ReturnType<typeof setTimeout>; done: Promise<void>; end: () => void } | null = null;
  private reportedAt = 0;
  private session = 0;

  constructor(db: Db, ask: Ask, now: () => number = Date.now) {
    this.db = db;
    this.ask = ask;
    this.now = now;
    this.clock = new ServerClock(now);
    this.records = new Records(db, this.clock);
    this.records.onQueued = () => this.syncAfter(PAUSE);
  }

  get profile(): Json | undefined {
    return this.db.meta<Json>("profile");
  }

  /** The front desk of a clinic uses this browser. */
  get isClinic(): boolean {
    return this.db.meta<boolean>("clinic") === true;
  }

  /** Where the panel of this person is. */
  get home(): string {
    return this.isClinic ? "/org" : "/dashboard";
  }

  private get api(): string {
    return this.isClinic ? `${API}/clinic` : API;
  }

  get code(): string | undefined {
    return this.db.meta("code");
  }

  /** This browser may answer the person who is using it. */
  get answers(): boolean {
    return this.state.ready && !this.state.signedOut;
  }

  private set(next: Partial<SyncState>) {
    this.state = { ...this.state, ...next };
    this.show(this.state);
  }

  // Start and end

  /** Reads what is in this browser. */
  async open(): Promise<void> {
    await this.db.load();
    const user = this.db.meta<number>("user");
    if (user === undefined) return;
    this.clock.load(this.db.meta<Json>("clock"));
    if (this.db.meta<number>("format") !== FORMAT) {
      await this.db.lists();
      await this.db.change(() => {
        this.records.forgetReceived();
        for (const key of ["cursor", "ready", "downloaded", "drugs_after", "drugs_done", "terms_at", "profile_at"]) this.db.setMeta(key, null);
        for (const table of ["drugs", "terms"] as const) for (const [key] of this.db.rows(table)) this.db.set(table, key, null);
        this.db.setMeta("format", FORMAT);
      });
    }
    this.set({
      on: true,
      user,
      step: "idle",
      ready: this.db.meta<boolean>("ready") === true && this.db.meta("refused") === undefined,
      signedOut: this.db.meta<boolean>("signed_out") === true,
      moved: this.db.meta<MovedSerial[]>("moved") ?? [],
    });
    this.count();
  }

  /** The person said that this is their own computer. */
  async turnOn(user: number, device: Device, isClinic = false): Promise<void> {
    if (this.state.user !== null && this.state.user !== user) await this.erase();
    await this.db.change(() => {
      this.db.setMeta("user", user);
      this.db.setMeta("device", device);
      this.db.setMeta("clinic", isClinic || null);
      this.db.setMeta("format", FORMAT);
      this.db.setMeta("left", null);
      if (!this.db.meta("uid")) this.db.setMeta("uid", crypto.randomUUID());
    });
    this.session++;
    this.set({ on: true, user, step: this.state.step === "off" ? "idle" : this.state.step });
  }

  /** Forgets everything here. */
  async erase(): Promise<void> {
    this.session++;
    this.stopTimer();
    this.reportedAt = 0;
    await this.db.clear();
    this.set({ ...OFF, online: this.state.online });
    await this.erased();
  }

  /** Tells the server that this browser no longer keeps anything, then forgets it. */
  async leave(): Promise<void> {
    if (this.code) await this.data("POST", `${this.api}/logout`).catch(() => undefined);
    await this.erase();
    await this.db.change(() => this.db.setMeta("left", true));
  }

  /** The website showed a page to this person, so they are signed in. */
  async seen(user: number): Promise<void> {
    if (!this.state.on) return;
    if (user !== this.state.user) return this.erase();
    if (this.state.signedOut) {
      await this.db.change(() => this.db.setMeta("signed_out", null));
      this.set({ signedOut: false, error: null });
    }
  }

  /** The sign-in ended by itself. The data is kept for the same person, unless this browser was removed. */
  async ended(): Promise<void> {
    if (!this.state.on) return;
    const removed = await this.ask("GET", `${API}/devices/${this.db.meta("uid")}`).then(
      (answer) => answer.data?.removed === true && this.code !== undefined,
      () => false,
    );
    if (removed) return this.erase();
    if (this.state.signedOut) return;
    await this.db.change(() => this.db.setMeta("signed_out", true));
    this.set({ signedOut: true, step: "idle" });
  }

  // Internet

  wentOffline() {
    if (this.state.online) this.set({ online: false });
  }

  cameOnline() {
    if (!this.state.online) this.set({ online: true });
  }

  /** Why nothing new may be written now. */
  get needsConnection(): boolean {
    const last = this.db.meta<number>("contact");
    const days = this.db.meta<number>("offline_days") ?? 7;
    return this.clock.wentBack || (last !== undefined && this.clock.time - last > days * DAY);
  }

  // Runs

  private stopTimer() {
    if (!this.soon) return;
    clearTimeout(this.soon.timer);
    this.soon.end();
    this.soon = null;
  }

  private syncAfter(wait: number) {
    this.stopTimer();
    let end = () => {};
    const done = new Promise<void>((resolve) => (end = resolve));
    const timer = setTimeout(() => {
      this.soon = null;
      this.count();
      void (this.state.online ? this.sync() : Promise.resolve()).finally(end);
    }, wait);
    (timer as { unref?: () => void }).unref?.();
    this.soon = { timer, done, end };
  }

  /** Ends when nothing is planned or running, so the browser lets this program live that long. */
  async settled(): Promise<void> {
    while (this.soon || this.run) await (this.soon?.done ?? this.run);
  }

  /** Sends and receives. A call during a run makes it go round once more. */
  sync(): Promise<void> {
    if (!this.state.on || this.state.signedOut) return Promise.resolve();
    if (this.run) {
      this.again = true;
      return this.run;
    }
    this.run = this.rounds().finally(() => (this.run = null));
    return this.run;
  }

  private async rounds() {
    const session = this.session;
    do {
      this.again = false;
      try {
        await this.once(session);
        this.check(session);
        if (this.db.meta("refused") !== undefined) await this.db.change(() => this.db.setMeta("refused", null));
        this.set({ step: "idle", ready: this.db.meta<boolean>("ready") === true, online: true, error: null });
      } catch (error) {
        if (error instanceof Ended || session !== this.session) return;
        await this.failed(error);
      }
      if (session === this.session && this.state.on) this.count();
    } while (this.again && session === this.session && this.state.on && !this.state.signedOut);
  }

  private async failed(error: unknown) {
    if (!(error instanceof Refusal)) {
      // No room, or an answer this version does not understand. The line on top says so instead of turning forever.
      console.error(error);
      this.set({ step: "idle", error: isFull(error) ? "This computer's storage is full, so the newest data could not be saved." : "The last sync failed. It will try again." });
      return;
    }
    if (error.offline) return this.set({ step: "idle", online: false, error: null });
    if (error.status === 429) {
      this.set({ online: true, error: null });
      return this.syncAfter(SLOW_DOWN);
    }
    if (error.status === 401 || error.status === 419) return this.ended();
    // Without a subscription, or without the right to use it, the website asks the server for everything, as before.
    if (error.status === 402 || error.status === 403) {
      const removed = await this.ask("GET", `${API}/devices/${this.db.meta("uid")}`).then((answer) => answer.data?.removed === true, () => false);
      if (removed && this.code) return this.erase();
      await this.db.change(() => this.db.setMeta("refused", error.message));
      return this.set({ step: "idle", online: true, ready: false, error: error.message });
    }
    this.set({ step: "idle", online: true, error: error.message });
  }

  private check(session: number) {
    if (session !== this.session) throw new Ended();
  }

  private async once(session: number) {
    if (!this.code) await this.register(session);
    if (!this.db.meta("downloaded")) await this.download(session);
    await this.push(session);
    await this.pull(session);
    await this.report(session);
  }

  count() {
    this.set({ ...this.records.count(), needsConnection: this.needsConnection, organization: this.profile?.organization?.name ?? null });
  }

  private async data(method: string, path: string, options: { query?: Json; body?: Json } = {}): Promise<Json> {
    return (await this.ask(method, path, { ...options, uid: this.db.meta("uid") })).data;
  }

  private async register(session: number) {
    const device = this.db.meta<Json>("device");
    const data = await this.data("POST", `${this.api}/devices`, { body: { device: { uid: this.db.meta("uid"), name: device?.name ?? "Browser", platform: "web", app_version: device?.version } } });
    this.check(session);
    await this.db.change(() => {
      this.useProfile(data);
      this.db.setMeta("head", data.head);
      this.db.setMeta("offline_days", data.offline_days);
      this.db.setMeta("code", data.device.code);
    });
  }

  private useProfile(data: Json) {
    const keys = ["user", "doctor", "chambers", "permissions", "pad", "packs", "medicine_organizations", "organization", "doctors", "lab_tests", "takes_bookings", "booking_device"];
    this.db.setMeta("profile", Object.fromEntries(keys.map((key) => [key, data[key]])));
    this.db.setMeta("profile_at", this.clock.time);
  }

  // First download

  private get maySeeLists(): boolean {
    return this.profile?.user?.role === "doctor";
  }

  /** Continues where it stopped when the browser was closed or the internet went away. */
  private async download(session: number) {
    // The website has no prescription pages for assistants, so they do not need medicines.
    if (this.maySeeLists) {
      await this.db.lists();
      await this.drugs(session);
      await this.terms(session);
    }
    await this.db.change(() => this.db.setMeta("downloaded", true));
  }

  private async drugs(session: number) {
    while (!this.db.meta("drugs_done")) {
      const after = this.db.meta<number>("drugs_after") ?? 0;
      this.set({ step: "medicines", done: this.db.rows("drugs").reduce((sum, [, part]) => sum + part.length, 0), error: null });
      const page = await this.data("GET", `${API}/bootstrap/drugs`, { query: { after, limit: LIST_SIZE } });
      this.check(session);
      await this.db.change(() => {
        if (page.rows.length > 0) this.db.set("drugs", `after ${after}`, page.rows.map(drugOf));
        if (page.next_after === null || page.next_after === undefined) this.db.setMeta("drugs_done", true);
        else this.db.setMeta("drugs_after", page.next_after);
      });
    }
  }

  private async terms(session: number) {
    for (const [set, kind] of Object.entries(TERM_SETS)) {
      const rows: Term[] = [];
      let after: number | null = 0;
      while (after !== null) {
        const page: Json = await this.data("GET", `${API}/bootstrap/${set}`, { query: { after, limit: LIST_SIZE } });
        this.check(session);
        rows.push(...page.rows.map((row: Json) => ({ id: row.id, en: row.en ?? null, bn: row.bn ?? null })));
        after = page.next_after ?? null;
      }
      await this.db.change(() => this.db.set("terms", kind, rows));
    }
    await this.db.change(() => this.db.setMeta("terms_at", this.clock.time));
  }

  // Sending

  /** What can go now: the oldest change of each record, unless it needs one that the server refused. */
  private sendable(): Waiting[] {
    const all = this.records.waiting();
    const key = (type: string, uuid: string) => `${type} ${uuid}`;
    const stuck = new Set(all.filter((change) => isProblem(change) && (this.records.byUuid(change.type, change.uuid)?.version ?? null) === null).map((change) => key(change.type, change.uuid)));
    const seen = new Set<string>();
    return all.filter((change) => {
      const own = key(change.type, change.uuid);
      if (Object.entries(PARENTS).some(([field, type]) => change.data[field] && stuck.has(key(type, change.data[field])))) stuck.add(own);
      const isFirst = !seen.has(own);
      seen.add(own);
      return isFirst && !isProblem(change) && !stuck.has(own);
    });
  }

  private async push(session: number) {
    for (;;) {
      const part = this.sendable().slice(0, PUSH_SIZE);
      if (part.length === 0) return;
      this.set({ step: "sending" });
      await this.db.change(() => {
        // Marked before it goes, on what is in the line now: the person may have written on meanwhile.
        for (const { seq } of part) {
          const change = this.db.get("outbox", seq);
          if (change) this.db.set("outbox", seq, { ...change, tried: true });
        }
      });
      const sent = part.flatMap(({ seq }) => this.db.get("outbox", seq) ?? []);
      const answer = await this.data("POST", `${this.api}/sync/push`, {
        body: {
          changes: sent.map((change) => ({
            id: change.changeId,
            type: change.type,
            uuid: change.uuid,
            operation: change.operation,
            ...(change.baseVersion === null ? {} : { base_version: change.baseVersion }),
            updated_at: change.madeAt,
            ...(change.operation === "upsert" ? { data: change.data } : {}),
          })),
        },
      });
      this.check(session);
      const answers = new Map<string, Json>(answer.results.map((row: Json) => [row.id, row]));
      let again = false;
      for (const change of sent) {
        const result = answers.get(change.changeId);
        if (!result || result.status === "failed" || !(await this.settle(change, result))) again = true;
      }
      this.count();
      // A fault on the server: these go with the next run, with the same id.
      if (again) return;
    }
  }

  /** False when the change has to go again later. */
  private async settle(change: Waiting, answer: Json): Promise<boolean> {
    if (answer.status === "applied" || (answer.status === "conflict" && answer.record && isSame(change, this.records.plain(change.type, answer.record)))) {
      const moved = await this.db.change(() => {
        const serial = this.records.accepted(change, answer);
        if (serial) this.db.setMeta("moved", [...this.state.moved, serial]);
        return serial;
      });
      if (moved) this.set({ moved: [...this.state.moved, moved] });
      return true;
    }
    if (answer.status === "rejected" && answer.code === "missing") {
      const all = this.records.waiting();
      const parentWaits = Object.entries(PARENTS).some(([field, type]) => change.data[field] && all.some((other) => other.type === type && other.uuid === change.data[field]));
      if (parentWaits) return false;
    }
    await this.db.change(() => this.records.refused(change, answer, answer.status === "conflict"));
    return true;
  }

  /** The patient knows the new serial. */
  async told(moved: MovedSerial): Promise<void> {
    const left = this.state.moved.filter((row) => JSON.stringify(row) !== JSON.stringify(moved));
    await this.db.change(() => this.db.setMeta("moved", left));
    this.set({ moved: left });
  }

  // Receiving

  private async pull(session: number) {
    let received = false;
    for (;;) {
      const cursor = this.db.meta<number>("cursor") ?? 0;
      if (!this.state.ready) this.set({ step: "records", done: cursor, total: this.db.meta<number>("head") ?? 0, error: null });
      const page = await this.data("GET", `${this.api}/sync/pull`, { query: { cursor, limit: PULL_SIZE } });
      this.check(session);
      if (page.reset) {
        await this.db.change(() => {
          this.records.forgetReceived();
          this.db.setMeta("cursor", 0);
          this.db.setMeta("profile_at", null);
          this.db.setMeta("complete", null);
        });
        // What this person may see has changed, so their chambers and rights are asked for in this run too.
        this.reportedAt = 0;
        continue;
      }
      const drugs = page.changes.filter((item: Json) => item.type === "drug");
      if (drugs.length > 0) await this.db.lists();
      await this.db.change(() => {
        this.receiveDrugs(drugs);
        for (const item of page.changes) if (item.type !== "drug") this.records.receive(item);
        this.db.setMeta("cursor", page.cursor);
      });
      received ||= page.changes.length > 0;
      if (!page.has_more) break;
    }
    // Only after everything came: a patient can come long before the visit that shows they were seen lately.
    if (!this.isClinic && this.db.meta("complete") && received) await this.askForStrangers(session);
    const today = this.clock.today;
    if (!this.db.meta("complete") || this.db.meta("pruned") !== today) {
      await this.db.change(() => {
        this.records.setAsked(this.records.strangers().visits);
        this.records.prune();
        this.db.setMeta("pruned", today);
        this.db.setMeta("complete", true);
      });
    }
    if (!this.db.meta("ready")) {
      await this.saveAnswers(session);
      await this.db.change(() => this.db.setMeta("ready", true));
    }
  }

  /** Somebody not seen for long came back. Their record is needed here again, with their allergies. */
  private async askForStrangers(session: number) {
    const { uuids, visits } = this.records.strangers();
    const phones = [...new Set(visits.map((visit) => text(visit.data.patient_phone)))];
    while (uuids.length > 0 || phones.length > 0) {
      const query = { uuids: uuids.splice(0, ASK_SIZE), phones: phones.splice(0, ASK_SIZE) };
      const found = await this.data("GET", `${API}/sync/patients`, { query });
      this.check(session);
      await this.db.change(() => {
        for (const item of found.changes) this.records.receive(item);
        for (const uuid of query.uuids) this.records.dropOrphans(uuid);
        this.records.setAsked(visits.filter((visit) => query.phones.includes(text(visit.data.patient_phone))));
      });
    }
  }

  private receiveDrugs(items: Json[]) {
    if (items.length === 0) return;
    const parts = new Map(this.db.rows("drugs").map(([key, rows]) => [key, [...rows]]));
    const at = new Map<string, [string, number]>();
    for (const [key, rows] of parts) rows.forEach((drug, index) => [drug.uuid, `id ${drug.id}`].forEach((name) => name && at.set(name, [key, index])));
    const touched = new Set<string>();
    for (const item of items) {
      const [key, index] = at.get(item.uuid) ?? at.get(`id ${item.data?.id}`) ?? ["new", -1];
      const rows = parts.get(key) ?? [];
      parts.set(key, rows);
      const hidden = item.operation === "delete" || !item.data;
      if (hidden && index < 0) continue;
      const drug = hidden ? { ...rows[index], is_active: false } : { ...drugOf(item.data), uuid: item.uuid };
      if (index < 0) at.set(item.uuid, [key, rows.push(drug) - 1]);
      else rows[index] = drug;
      touched.add(key);
    }
    for (const key of touched) this.db.set("drugs", key, parts.get(key));
  }

  /** Small answers that are kept as the server gave them. */
  private async saveAnswers(session: number) {
    if (!this.maySeeLists) return;
    for (const name of ["settings", "specialty"]) {
      const data = await this.data("GET", `/api/v1/doctor/rx/${name}`);
      this.check(session);
      await this.db.change(() => this.db.setMeta(name, data));
    }
  }

  private async report(session: number) {
    if (!this.needsConnection && Math.abs(this.now() - this.reportedAt) < REPORT_EVERY) return;
    const all = this.records.waiting();
    const pending: Record<string, number> = {};
    for (const change of all) pending[change.type] = (pending[change.type] ?? 0) + 1;
    const data = await this.data("POST", `${this.api}/sync/status`, {
      body: { pending, failed: all.filter(isProblem).length, last_synced_at: this.clock.iso, app_version: this.db.meta<Json>("device")?.version },
    });
    this.check(session);
    this.reportedAt = this.now();
    this.clock.set(data.server_time);
    await this.db.change(() => {
      this.db.setMeta("offline_days", data.offline_days);
      this.db.setMeta("contact", this.clock.time);
      this.db.setMeta("clock", this.clock.saved());
    });

    const booksChanged = data.takes_bookings !== undefined && data.takes_bookings !== this.profile?.takes_bookings;
    if (booksChanged || this.isOlder("profile_at", HOUR)) {
      const fresh = await this.data("GET", `${this.api}/profile`);
      this.check(session);
      await this.db.change(() => this.useProfile(fresh));
      await this.saveAnswers(session);
    }
    if (this.maySeeLists && this.isOlder("terms_at", DAY)) {
      await this.db.lists();
      await this.terms(session);
    }
  }

  private isOlder(key: string, age: number): boolean {
    const at = this.db.meta<number>(key);
    return at === undefined || Math.abs(this.clock.time - at) > age;
  }
}

export const isFull = (error: unknown): boolean => error instanceof DOMException && error.name === "QuotaExceededError";

function drugOf(row: Json): Drug {
  return {
    id: row.id,
    uuid: row.uuid ?? null,
    brand: row.brand ?? "",
    generic: row.generic ?? "",
    form: row.form ?? "",
    strength: row.strength ?? "",
    display_name: row.display_name ?? "",
    match_key: row.match_key ?? "",
    company: row.company ?? null,
    classes: typeof row.classes === "string" ? JSON.parse(row.classes || "[]") : (row.classes ?? []),
    doctor_id: row.doctor_id ?? null,
    organization_id: row.organization_id ?? null,
    is_active: row.is_active !== false && row.is_active !== 0,
  };
}

const NOT_COMPARED = new Set(["serial", "expected_time", "source", "lock_version", "created_at", "updated_at", "finalized_at", "submitted_at", "uuid"]);

function plainText(value: unknown): string {
  if (value === null || value === undefined) return "";
  if (Array.isArray(value)) return value.map(plainText).join(",");
  if (typeof value === "object") {
    return Object.entries(value)
      .map(([key, item]) => [key, plainText(item)])
      .filter(([, item]) => item !== "")
      .map(([key, item]) => `${key}=${item}`)
      .sort()
      .join(";");
  }
  const written = text(value);
  return written !== "" && !Number.isNaN(Number(written)) ? String(Number(written)) : written;
}

/** Both sides hold the same, so there is nothing to choose. */
function isSame(change: Waiting, record: Json): boolean {
  return change.operation === "upsert" && Object.keys(record).every((key) => NOT_COMPARED.has(key) || !(key in change.data) || plainText(change.data[key]) === plainText(record[key]));
}
