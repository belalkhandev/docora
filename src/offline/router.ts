import { BillsDesk } from "./bills.ts";
import { ClinicPages } from "./clinic-pages.ts";
import { FIRST_LOCAL_ID, Refusal, idIn, int, type Json, type Rec } from "./data.ts";
import { Desk, idOf } from "./desk.ts";
import { ListsDesk } from "./lists.ts";
import { Pages, type Page } from "./pages.ts";
import { PatientsDesk } from "./patients.ts";
import { RxDesk } from "./prescriptions.ts";
import type { SyncEngine } from "./sync.ts";
import { isFull } from "./sync.ts";
import { VisitsDesk } from "./visits.ts";

export interface Asked {
  method: string;
  path: string;
  query: Json;
  body: Json;
}

/** Another address or content for the server, with how long to wait before this browser answers itself. */
export interface Change {
  path?: string;
  query?: Json;
  body?: Json;
  wait?: number;
}

export type Answer<T> =
  | { is: "server"; answer: T }
  | { is: "page"; page: Page }
  | { is: "redirect"; to: string }
  | { is: "json"; status: number; body: unknown }
  | { is: "empty" };

/** Sends it to the server. Throws a `Refusal` with status 0 when the server cannot be reached. */
export type Send<T> = (change?: Change) => Promise<T>;

const RX = "/dashboard/rx-api/";
const BILLS = "/org/bills";
const WRITE = "/dashboard/prescriptions/write";
const FIND = "/dashboard/prescriptions/find";

const READ = 8_000;
const HELP = 4_000;
const CHANGE = 15_000;
/** Suggestions while typing. They do not depend on what waits, so nothing is sent first. */
const HELPERS = new Set(["drugs", "drugs/alternatives", "terms", "dosage", "custom-suggestions", "safety-check"]);

const json = (body: unknown, status = 200) => ({ is: "json" as const, status, body });
const data = (found: unknown, status = 200) => json({ data: found }, status);
const EMPTY = { is: "empty" as const };

/**
 * Decides for every request of the website whether the server or this browser answers it. The website's pages do not
 * notice the difference: the answers are the server's own. While there is internet the server answers what is read, after
 * the work that waits was sent. What is written for a record of this browser is saved here first, then sent.
 */
export class Router {
  readonly desk: Desk;
  readonly visits: VisitsDesk;
  readonly patients: PatientsDesk;
  readonly lists: ListsDesk;
  readonly rx: RxDesk;
  readonly pages: Pages;
  readonly bills: BillsDesk;
  readonly clinic: ClinicPages;
  private readonly engine: SyncEngine;
  /** The prescription in the server's own session. Undefined until the server told it. */
  private serverDraft: number | null | undefined;

  constructor(engine: SyncEngine) {
    this.engine = engine;
    this.desk = new Desk(engine);
    this.visits = new VisitsDesk(this.desk);
    this.patients = new PatientsDesk(this.desk);
    this.lists = new ListsDesk(this.desk);
    this.rx = new RxDesk(this.desk, this.patients, this.lists);
    this.pages = new Pages(this.desk, this.visits, this.patients, this.rx, this.lists);
    this.bills = new BillsDesk(this.desk);
    this.clinic = new ClinicPages(this.desk, this.visits, this.bills);
  }

  private get bookings(): string {
    return `${this.desk.home}/appointments`;
  }

  async answer<T>(asked: Asked, send: Send<T>): Promise<Answer<T>> {
    try {
      if (asked.path.startsWith(RX)) return await this.prescribing(asked.path.slice(RX.length), asked, send);
      const chamber = idIn(asked.path, "/api/v1/chambers/*/availability");
      if (chamber !== null) return await this.either(send, () => this.found(this.visits.availability(chamber)), READ);
      if (asked.method !== "GET" && this.desk.isClinic && asked.path.startsWith(BILLS)) return await this.billing(asked, send);
      if (asked.method !== "GET") return await this.booking(asked, send);
      return await this.page(asked, send);
    } catch (error) {
      if (error instanceof Refusal) {
        const refusal = error.offline ? this.desk.refusal("needs_internet", null, {}, 503) : error;
        return json({ message: refusal.message, errors: refusal.errors }, refusal.status);
      }
      if (!isFull(error)) throw error;
      // Nothing was half saved: every change is one step.
      return json({ message: this.desk.refusal("storage_full").message, errors: {} }, 507);
    }
  }

  // Server or here

  private async server<T>(send: Send<T>, change: Change = {}): Promise<Answer<T>> {
    if (!this.engine.state.online) throw new Refusal(0, "offline");
    try {
      return { is: "server", answer: await send(change) };
    } catch (error) {
      if (error instanceof Refusal && error.offline) this.engine.wentOffline();
      throw error;
    }
  }

  /** The server's answer, or this browser's when the server cannot be reached. */
  private async either<T>(send: Send<T>, here: () => Answer<T> | Promise<Answer<T>>, wait: number, change: Change = {}): Promise<Answer<T>> {
    try {
      return await this.server(send, { ...change, wait });
    } catch (error) {
      if (!(error instanceof Refusal && error.offline)) throw error;
      return here();
    }
  }

  /** Sends what waits, so the server's answer has it. */
  private async flush() {
    if (this.engine.state.online && this.desk.records.waiting().length > 0) await within(READ, this.engine.sync());
  }

  private waits(record: Rec): boolean {
    return this.desk.records.lineOf(record.type, record.uuid).length > 0;
  }

  private found<T>(answer: unknown): Answer<T> {
    if (answer === null) throw this.desk.refusal("needs_internet", null, {}, 503);
    return data(answer);
  }

  /** What only the server can do. Unsent work goes first, so the server knows what this is about. */
  private async onlyServer<T>(send: Send<T>, record: Rec | null, change: Change = {}): Promise<Answer<T>> {
    await this.flush();
    if (record && this.engine.state.online && (this.now(record).onlineId === null || this.waits(record))) throw this.desk.refusal("not_sent_yet", null, {}, 409);
    const answer = await this.server(send, { ...change, wait: CHANGE });
    void this.engine.sync();
    return answer;
  }

  private now(record: Rec): Rec {
    return this.desk.records.byUuid(record.type, record.uuid) ?? record;
  }

  // Prescriptions, patients and lists

  private async prescribing<T>(area: string, { method, query, body }: Asked, send: Send<T>): Promise<Answer<T>> {
    const isRead = method === "GET" || area === "safety-check";
    if (HELPERS.has(area)) {
      return this.either(
        send,
        async () => {
          await this.desk.db.lists();
          return data(this.help(area, query, body));
        },
        HELP,
      );
    }
    if (isRead) return this.readRx(area, query, send);

    const { records } = this.desk;
    const template = records.find("rx_template", idIn(area, "templates/*"));
    if (area === "templates" && method === "POST") return data(await this.lists.saveTemplate(body), 201);
    if (template && method === "PUT") return data(await this.lists.saveTemplate(body, template));
    if (area === "dosage-defaults" && method === "PUT") {
      await this.desk.db.lists();
      return data(await this.lists.saveDose(body));
    }
    const gone = template ?? records.find("dosage_default", idIn(area, "dosage-defaults/*"));
    if (gone && method === "DELETE") {
      await this.lists.remove(gone);
      return EMPTY;
    }
    if (area.startsWith("settings/") && method === "PUT") return data(await this.lists.saveSettings(area.slice("settings/".length), body));
    if (area.startsWith("patients")) return this.changePatient(area, method, body, send);
    if (area.startsWith("prescriptions")) return this.changeRx(area, method, body, send);
    return this.server(send);
  }

  private help(area: string, query: Json, body: Json): unknown {
    if (area === "drugs") return this.lists.search(query);
    if (area === "drugs/alternatives") return this.lists.alternatives(query);
    if (area === "terms") return this.lists.terms(query);
    if (area === "dosage") return this.lists.dosage(query);
    if (area === "custom-suggestions") return this.lists.custom(query);
    return this.lists.safety(body);
  }

  private async readRx<T>(area: string, query: Json, send: Send<T>): Promise<Answer<T>> {
    await this.flush();
    const id = idIn(area, "prescriptions/*") ?? idIn(area, "prescriptions/*/pad");
    const rx = this.desk.records.find("prescription", id);
    const patient = this.desk.records.find("patient", idIn(area, "patients/*"));
    const here = (): Answer<T> => {
      if (rx) {
        const document = this.rx.document(rx, id);
        if (!document || !area.endsWith("/pad")) return this.found(document);
        const { settings, chambers, doctor } = this.rx.context();
        return data({ document, settings, chambers, doctor });
      }
      if (patient) return data(this.pages.patient(patient));
      if (area === "patients") return data(this.patients.search(query));
      if (area === "patients/list") return json(this.patients.list(query));
      if (area === "prescriptions") return json(this.rx.list(query));
      if (area === "prescriptions/overview") return data(this.rx.overview());
      if (area === "templates") return data(this.lists.templates());
      if (area === "settings") return data(this.lists.settings());
      return this.found(null);
    };
    const record = rx ?? patient;
    if (rx && this.waits(rx) && !rx.partial) return here();
    if (record && record.onlineId === null) return here();
    return this.either(send, here, READ, { path: this.serverPath(RX + area) });
  }

  private async changePatient<T>(area: string, method: string, body: Json, send: Send<T>): Promise<Answer<T>> {
    // The server knows people this browser has let go, so it is asked first.
    if (area === "patients") {
      const answer = await this.either<T>(send, async () => data(await this.patients.create(body), 201), CHANGE);
      if (answer.is === "server") await this.catchUp();
      return answer;
    }
    const patient = this.desk.records.find("patient", idIn(area, "patients/*") ?? idIn(area, "patients/*/vitals"));
    if (patient && method === "PUT") return data(await this.patients.update(patient, body));
    if (patient && method === "POST") return data(await this.patients.addVitals(patient, body), 201);
    return this.onlyServer(send, this.desk.records.find("patient", int(area.split("/")[1])), { path: this.serverPath(RX + area) });
  }

  private async changeRx<T>(area: string, method: string, body: Json, send: Send<T>): Promise<Answer<T>> {
    const { records } = this.desk;
    if (area === "prescriptions") {
      await this.flush();
      const visit = records.find("appointment", body.appointment_id);
      const patient = body.appointment_id ? null : records.find("patient", body.patient_id);
      const start = async (): Promise<Answer<T>> => (visit || patient ? data(this.rx.document(await this.rx.start(visit, patient, body.chamber_id)), 201) : this.found(null));
      const about = visit ?? patient;
      if (about && (this.now(about).onlineId === null || this.waits(about))) return start();
      const ids = about ? { [visit ? "appointment_id" : "patient_id"]: about.onlineId } : {};
      const answer = await this.either(send, start, CHANGE, { body: { ...body, ...ids } });
      if (answer.is === "server") await this.catchUp();
      return answer;
    }

    const id = int(area.split("/")[1]);
    const step = area.split("/")[2] ?? "";
    let rx = records.find("prescription", id);
    if (!rx || rx.partial || method === "DELETE" || step === "void" || step === "amend") return this.onlyServer(send, rx, { path: this.serverPath(RX + area) });

    if (method === "PUT") {
      // Somebody may have changed it elsewhere, and this browser has not heard of it yet.
      if (this.engine.state.online && !this.waits(rx) && this.rx.isStale(rx, body)) await within(READ, this.engine.sync());
      return data(this.rx.document(await this.rx.save(rx, body), id));
    }
    if (step === "finalize") {
      rx = await this.rx.finalize(rx);
      if (this.engine.state.online) void this.engine.sync();
      return data(this.rx.document(rx, id));
    }
    if (step === "follow-up") {
      const original = rx;
      await this.flush();
      const copy = async (): Promise<Answer<T>> => data(this.rx.document(await this.rx.followUp(original)), 201);
      if (this.now(original).onlineId === null || this.waits(original)) return copy();
      const answer = await this.either(send, copy, CHANGE, { path: this.serverPath(RX + area) });
      if (answer.is === "server") await this.catchUp();
      return answer;
    }
    return this.onlyServer(send, rx, { path: this.serverPath(RX + area) });
  }

  /** After the server made something new, so the next change finds it here. */
  private async catchUp() {
    await within(HELP, this.engine.sync());
  }

  // Appointments and the queue

  private async booking<T>({ method, path, body }: Asked, send: Send<T>): Promise<Answer<T>> {
    const { records } = this.desk;
    if (!path.startsWith(this.bookings)) return this.server(send);
    const area = path.slice(this.bookings.length + 1);
    if (path === this.bookings && method === "POST") {
      const before = records.find("appointment", body.follow_up_of_id);
      await this.flush();
      const online = { ...body, follow_up_of_id: before ? this.now(before).onlineId : (body.follow_up_of_id ?? null) };
      return this.changed(
        await this.either(
          send,
          async () => {
            await this.visits.book(body);
            return EMPTY;
          },
          CHANGE,
          { body: online },
        ),
      );
    }

    const queue = /^queue\/(\d+)\/(next|recall|call\/(\d+))$/.exec(area);
    if (queue && method === "POST") {
      const chamber = Number(queue[1]);
      const visit = queue[3] ? records.find("appointment", Number(queue[3])) : undefined;
      await this.flush();
      const here = async (): Promise<Answer<T>> => {
        await this.visits.call(chamber, { visit, series: body.series ?? null, again: queue[2] === "recall" });
        return EMPTY;
      };
      // A visit the server does not have yet cannot be called there.
      if (visit && this.now(visit).onlineId === null) return here();
      return this.either(send, here, CHANGE, { path: this.serverPath(path) });
    }

    const visit = records.find("appointment", idIn(area, "*") ?? idIn(area, "*/status"));
    if (!visit || !["PUT", "PATCH"].includes(method)) return this.server(send);
    const here = async (): Promise<Answer<T>> => {
      await (method === "PUT" ? this.visits.edit(this.now(visit), body) : this.visits.setStatus(this.now(visit), body.status));
      return EMPTY;
    };
    await this.flush();
    if (this.now(visit).onlineId === null || this.waits(visit)) return here();
    return this.changed(await this.either(send, here, CHANGE, { path: this.serverPath(path) }));
  }

  // Bills

  private async billing<T>({ method, path, body }: Asked, send: Send<T>): Promise<Answer<T>> {
    const { records } = this.desk;
    if (path !== BILLS || method !== "POST") {
      const bill = records.find("patient_bill", idIn(path, `${BILLS}/*/\\w+`));
      return this.onlyServer(send, bill, { path: this.serverPath(path) });
    }
    await this.flush();
    const here = async (): Promise<Answer<T>> => json({ id: idOf(await this.bills.create(body)) }, 201);
    const visit = records.find("appointment", body.appointment_id);
    if (visit && (this.now(visit).onlineId === null || this.waits(visit))) return here();
    return this.changed(await this.either(send, here, CHANGE, { body: { ...body, appointment_id: visit?.onlineId ?? body.appointment_id ?? null } }));
  }

  private changed<T>(answer: Answer<T>): Answer<T> {
    if (answer.is === "server") void this.engine.sync();
    return answer;
  }

  // Pages

  private async page<T>({ path, query }: Asked, send: Send<T>): Promise<Answer<T>> {
    if (path === WRITE || path.startsWith(`${WRITE}/`)) return this.writer(path, query, send);
    if (path === FIND) return this.either(send, () => this.find(query), READ);
    if (this.desk.isClinic) return this.clinicPage(path, query, send);
    if (path === "/dashboard" && !this.desk.isDoctor && !this.engine.state.online) return { is: "redirect", to: this.bookings };
    await this.flush();
    const visit = this.desk.records.find("appointment", idIn(path, `${this.bookings}/*/edit`));
    const patient = this.desk.records.find("patient", idIn(path, "/dashboard/prescriptions/patients/*"));
    const record = visit ?? patient;
    const here = () => this.local<T>(path, query);
    if (record && (record.onlineId === null || (visit && this.waits(visit)))) return here();
    return this.either(send, here, READ, { path: this.serverPath(path) });
  }

  private async clinicPage<T>(path: string, query: Json, send: Send<T>): Promise<Answer<T>> {
    const { records } = this.desk;
    const { start } = this.clinic;
    if (path === "/org" && start !== null && !this.engine.state.online) return { is: "redirect", to: start };
    await this.flush();
    const visit = records.find("appointment", idIn(path, `${this.bookings}/*/edit`) ?? (path === `${BILLS}/new` ? int(query.appointment) : null));
    const record = visit ?? records.find("patient_bill", idIn(path, `${BILLS}/*`) ?? idIn(path, `${BILLS}/*/receipt`));
    const here = () => this.local<T>(path, query);
    if (record && (record.onlineId === null || this.waits(record))) return here();
    const change: Change = { path: this.serverPath(path) };
    if (record && query.appointment) change.query = { ...query, appointment: record.onlineId };
    return this.either(send, here, READ, change);
  }

  private async local<T>(path: string, query: Json): Promise<Answer<T>> {
    const page = (this.desk.isClinic ? this.clinic : this.pages).show(path.replace(/\/$/, ""), query);
    return { is: "page", page: page ?? { component: this.desk.isClinic ? "Org/Offline" : "Dashboard/Offline", props: {} } };
  }

  private find<T>(query: Json): Answer<T> {
    const rx = this.rx.byCode(String(query.code ?? ""));
    if (rx && !rx.partial) return { is: "redirect", to: `${WRITE}/${idOf(rx)}` };
    return { is: "redirect", to: `/dashboard/prescriptions?search=${encodeURIComponent(String(query.code ?? "").slice(0, 100))}` };
  }

  /** 0 when the person started a new page, which is not the same as not knowing. */
  private async setDraft(id: number | null): Promise<void> {
    if (this.desk.db.meta<number>("draft") !== (id ?? 0)) await this.desk.db.change(() => this.desk.db.setMeta("draft", id ?? 0));
  }

  /** The server keeps the prescription being written in its session, so the two are kept the same. */
  private async writer<T>(path: string, query: Json, send: Send<T>): Promise<Answer<T>> {
    const { records } = this.desk;
    // The writer saves with the number of the last change, so both sides should have it.
    if (this.engine.state.online) await within(READ, this.engine.sync());

    if (query.appointment) {
      const visit = records.find("appointment", int(query.appointment));
      const here = async (): Promise<Answer<T>> => {
        if (!visit) return { is: "page", page: { component: "Dashboard/Offline", props: {} } };
        await this.setDraft((await this.rx.start(this.now(visit), null, null)).id);
        return { is: "redirect", to: WRITE };
      };
      if (visit && (this.now(visit).onlineId === null || this.waits(visit))) return here();
      return this.either(send, here, CHANGE, { query: { appointment: visit?.onlineId ?? query.appointment } });
    }

    const id = idIn(path, `${WRITE}/*`);
    if (id !== null) {
      const rx = records.find("prescription", id);
      const here = async (): Promise<Answer<T>> => {
        if (!rx || rx.partial) return { is: "page", page: { component: "Dashboard/Offline", props: { reason: "This prescription is older than what this computer keeps." } } };
        await this.setDraft(id);
        return { is: "redirect", to: WRITE };
      };
      if (rx && !rx.partial && (this.now(rx).onlineId === null || this.waits(rx))) return here();
      const online = rx?.onlineId ?? id;
      const answer = await this.either(send, here, READ, { path: `${WRITE}/${online}` });
      if (answer.is === "server") await this.setServerDraft(online);
      return answer;
    }

    if (query.new) {
      await this.setDraft(null);
      const answer = await this.either<T>(send, () => ({ is: "redirect", to: WRITE }), READ);
      if (answer.is === "server") this.serverDraft = null;
      return answer;
    }

    const draft = this.pages.draft();
    if (draft && !draft.partial && (draft.onlineId === null || this.waits(draft))) return this.local(path, query);
    const kept = this.desk.db.meta<number>("draft");
    const wanted = kept === undefined ? undefined : (draft?.onlineId ?? (kept || null));
    if (this.serverDraft !== undefined && wanted !== undefined && wanted !== this.serverDraft && this.engine.state.online) {
      return { is: "redirect", to: wanted === null ? `${WRITE}?new=1` : `${WRITE}/${wanted}` };
    }
    return this.either(send, () => this.local(path, query), READ);
  }

  private async setServerDraft(id: number | null) {
    this.serverDraft = id;
    await this.setDraft(id);
  }

  /** Keeps from the server's own pages what this browser cannot work out later. */
  async learn({ component, props }: Page): Promise<void> {
    const { db } = this.desk;
    if (component === "Dashboard/Prescriptions/Write" && !props.templateMode && "document" in props) {
      const id: number | null = props.document?.id ?? null;
      this.serverDraft = id;
      if (id === null || this.pages.draft()?.onlineId !== id) await this.setDraft(id);
    }
    if (component === "Dashboard/Overview" && props.overview) {
      const { profile, chambers, specialties, overview } = props;
      await db.change(() => db.setMeta("overview", { profile, chambers, specialties, overview }));
    }
    if (component === "Org/Appointments/Queue" && props.screenUrl && props.screenUrl !== db.meta("screen_url")) await db.change(() => db.setMeta("screen_url", props.screenUrl));
    if (component === "Dashboard/Appointments/Queue" || component === "Org/Appointments/Queue") {
      if (props.chambers) {
        const urls = Object.fromEntries(props.chambers.map((chamber: Json) => [chamber.id, chamber.display_url]));
        if (JSON.stringify(urls) !== JSON.stringify(db.meta("queue_urls"))) await db.change(() => db.setMeta("queue_urls", urls));
      }
      if (props.today) await this.visits.learnCalled(props.today);
    }
  }

  /** The sign-in is new, and so is the server's session. */
  forgetSession() {
    this.serverDraft = undefined;
  }

  /** The same address with the server's ids. */
  private serverPath(path: string): string {
    return path.replace(/\/(\d+)(?=\/|$)/g, (whole, digits) => {
      const id = Number(digits);
      if (id < FIRST_LOCAL_ID) return whole;
      const record = ["prescription", "patient", "appointment", "vital", "patient_bill"].map((type) => this.desk.records.find(type, id)).find(Boolean);
      return `/${record?.onlineId ?? id}`;
    });
  }
}

/** Waits for something to end, but not longer. */
export function within(most: number, task: Promise<unknown>): Promise<void> {
  return new Promise((resolve) => {
    const timer = setTimeout(resolve, most);
    task.then(
      () => undefined,
      () => undefined,
    ).finally(() => {
      clearTimeout(timer);
      resolve();
    });
  });
}
