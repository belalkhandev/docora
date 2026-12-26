import type { ServerClock } from "./clock.ts";
import { FIRST_LOCAL_ID, addDays, canKeepMine, isProblem, lower, mobile, serialLabel, text, type Json, type MovedSerial, type Rec, type Waiting } from "./data.ts";
import type { Db } from "./db.ts";

/** How long a patient stays on this computer after they were last seen. */
export const KEEP_DAYS = 90;
/** Older prescriptions of a patient who is still here keep only what lists and the next prescription need. */
const FULL_DAYS = 365;

/** Which field of a record names which other record. */
export const PARENTS: Record<string, string> = {
  patient_uuid: "patient",
  appointment_uuid: "appointment",
  follow_up_of_uuid: "prescription",
  amends_uuid: "prescription",
};

const keyOf = (type: string, uuid: string) => `${type} ${uuid}`;

export const time = (value: unknown): number => (value ? Date.parse(String(value)) || 0 : 0);

/** Newest first, as the server orders by id. */
export const newestFirst = (a: Rec, b: Rec) => time(b.data.created_at) - time(a.data.created_at) || b.id - a.id;

/**
 * The records in this browser and the changes that wait to be sent, by the same rules as Docora's phone app. Every method
 * that changes something runs inside `db.change`.
 */
export class Records {
  readonly db: Db;
  readonly clock: ServerClock;
  /** Called when a change was put in the line. */
  onQueued: () => void = () => undefined;

  constructor(db: Db, clock: ServerClock) {
    this.db = db;
    this.clock = clock;
  }

  // Reading

  all(type: string): Rec[] {
    return this.db.derived(`all ${type}`, type, () =>
      this.db
        .rows("records")
        .filter(([, record]) => record.type === type && !record.gone)
        .map(([, record]) => record),
    );
  }

  /** The records of a type, grouped by something they have in common. */
  by(type: string, name: string, key: (record: Rec) => string | number | null | undefined): Map<string | number, Rec[]> {
    return this.db.derived(`${type} by ${name}`, type, () => {
      const groups = new Map<string | number, Rec[]>();
      for (const record of this.all(type)) {
        const at = key(record);
        if (at === null || at === undefined || at === "") continue;
        const group = groups.get(at);
        if (group) group.push(record);
        else groups.set(at, [record]);
      }
      return groups;
    });
  }

  of(type: string, field: string, value: unknown): Rec[] {
    return this.by(type, field, (record) => record.data[field]).get(value as string) ?? [];
  }

  /** By the id given here or the server's. */
  find(type: string, id: number | null | undefined): Rec | null {
    if (id === null || id === undefined) return null;
    const known = this.by(type, "id", (record) => record.id).get(id)?.[0] ?? this.by(type, "online id", (record) => record.onlineId).get(id)?.[0];
    if (known) return known;
    const alias = this.db.rows("aliases").find(([key, value]) => key.startsWith(`${type} `) && value.id === id);
    return alias ? this.byUuid(type, alias[1].to) : null;
  }

  byUuid(type: string, uuid: string | null | undefined): Rec | null {
    if (!uuid) return null;
    const record = this.db.get("records", keyOf(type, this.current(type, uuid)));
    return record && !record.gone ? record : null;
  }

  waiting(): Waiting[] {
    return this.db.derived("waiting", "outbox", () => this.db.rows("outbox").map(([, change]) => change).sort((a, b) => a.seq - b.seq));
  }

  lineOf(type: string, uuid: string): Waiting[] {
    return this.waiting().filter((change) => change.type === type && change.uuid === uuid);
  }

  private current(type: string, uuid: string): string {
    return this.db.get("aliases", keyOf(type, uuid))?.to ?? uuid;
  }

  private put(record: Rec) {
    this.db.set("records", keyOf(record.type, record.uuid), record);
  }

  private drop(record: Rec) {
    this.db.set("records", keyOf(record.type, record.uuid), null);
  }

  // Changes made here

  /**
   * Saves a record here and puts the change in the line to be sent. Without `send` the change is only shown, because the
   * server makes the same one by itself, such as completing the visit of a saved prescription.
   */
  save(type: string, data: Json, uuid: string | null = null, send = true): Rec {
    const old = this.byUuid(type, uuid);
    const id = uuid === null ? crypto.randomUUID() : this.current(type, uuid);
    const now = this.clock.iso;
    const body: Json = { ...data, uuid: id, created_at: data.created_at ?? now, updated_at: now };
    const line = this.lineOf(type, id);
    const record: Rec = old
      ? {
          ...old,
          data: body,
          ...(old.base === null && old.version !== null && line.length === 0 ? { base: old.data, baseVersion: old.version } : {}),
          called: body.status === "cancelled" ? null : old.called,
        }
      : { type, id: this.db.count("next_id", FIRST_LOCAL_ID), uuid: id, onlineId: null, version: null, data: body, base: null, baseVersion: null, partial: false, called: null, gone: false };
    this.put(record);
    if (send) this.queue(record, "upsert", old?.version ?? null, line);
    return record;
  }

  remove(record: Rec) {
    const line = this.lineOf(record.type, record.uuid);
    if (record.version === null && !line.some((change) => change.tried)) {
      line.forEach((change) => this.db.set("outbox", change.seq, null));
      this.drop(record);
      return;
    }
    this.put({ ...record, gone: true });
    this.queue(record, "delete", record.version, line);
  }

  /**
   * One waiting change per record. One that was sent without an answer stays as it was, because the server may have it,
   * and the newer one waits behind it.
   */
  private queue(record: Rec, operation: "upsert" | "delete", version: number | null, line: Waiting[]) {
    const last = line.at(-1);
    const values = { operation, data: record.data, madeAt: this.clock.iso };
    if (!last || (last.state === "waiting" && last.tried)) {
      const seq = Math.max(0, ...this.waiting().map((change) => change.seq)) + 1;
      this.db.set("outbox", seq, {
        ...values,
        seq,
        changeId: crypto.randomUUID(),
        type: record.type,
        uuid: record.uuid,
        baseVersion: last ? null : version,
        state: "waiting",
        tried: false,
        code: null,
        message: null,
        server: null,
        serverVersion: null,
      });
    } else {
      // A refused change that was corrected goes again. A conflict still needs the person's choice.
      this.db.set("outbox", last.seq, { ...(last.state === "rejected" ? this.again(last) : last), ...values });
    }
    this.onQueued();
  }

  private again(change: Waiting): Waiting {
    return {
      ...change,
      changeId: crypto.randomUUID(),
      state: "waiting",
      tried: false,
      code: null,
      message: null,
      server: null,
      serverVersion: null,
      baseVersion: change.serverVersion ?? change.baseVersion,
    };
  }

  /** A patient called from here while offline. It is not sent: it only matters at that moment. */
  setCalled(visit: Rec, at: string | null) {
    this.put({ ...visit, called: at });
  }

  // What the server says

  /** One item of the server's list of changes. A record with a change of its own in the line keeps showing that; the server's copy is kept beside it. */
  receive(item: Json) {
    const uuid = this.current(item.type, item.uuid);
    const waits = this.lineOf(item.type, uuid).length > 0;
    if (item.operation === "delete") {
      const known = this.db.get("records", keyOf(item.type, uuid));
      if (known && !waits) this.drop(known);
      return;
    }
    this.write(item.type, uuid, item.data, item.version, item.online_id ?? null, waits);
  }

  private write(type: string, uuid: string, data: Json, version: number, onlineId: number | null, beside = false) {
    const known = this.db.get("records", keyOf(type, uuid));
    if (beside && known) {
      this.put({ ...known, base: this.plain(type, data), baseVersion: version, onlineId });
      return;
    }
    const partial = type === "prescription" && data.status !== "draft" && text(data.date) < this.clock.dayAgo(FULL_DAYS);
    const body = partial ? this.summaryOnly(data) : this.plain(type, data);
    this.put({
      type,
      uuid,
      id: known?.id ?? onlineId ?? this.db.count("next_id", FIRST_LOCAL_ID),
      onlineId,
      version,
      data: body,
      base: null,
      baseVersion: null,
      partial,
      called: body.status === "cancelled" ? null : (known?.called ?? null),
      gone: known?.gone ?? false,
      asked: known?.asked,
    });
  }

  /** The server sends a birth date as the moment that day began there. Here it is only a day. */
  plain(type: string, data: Json): Json {
    const birth = data.date_of_birth;
    return type !== "patient" || typeof birth !== "string" || birth.length <= 10 ? data : { ...data, date_of_birth: this.clock.dayOf(birth) };
  }

  private summaryOnly(rx: Json): Json {
    const kept = ["diagnoses", "vitals", "followUp", "history", "gynaeHistory", "bodyMetrics"].filter((key) => rx.content?.[key] !== undefined);
    return { ...rx, content: Object.fromEntries(kept.map((key) => [key, rx.content[key]])) };
  }

  /** The server has the change. Its copy replaces ours unless a newer change is waiting already. */
  accepted(change: Waiting, answer: Json): MovedSerial | null {
    this.db.set("outbox", change.seq, null);
    const record: Json | null = answer.record ?? null;
    if (record === null) {
      const known = this.db.get("records", keyOf(change.type, change.uuid));
      if (known && (change.operation === "delete" || answer.repeated)) this.drop(known);
      return null;
    }
    const uuid: string = record.uuid ?? change.uuid;
    if (uuid !== change.uuid) this.adopt(change.type, change.uuid, uuid);
    const next = this.lineOf(change.type, uuid)[0];
    const before = this.byUuid(change.type, uuid);
    this.write(change.type, uuid, record, answer.version ?? 0, answer.online_id ?? null, next !== undefined);
    if (next) {
      this.db.set("outbox", next.seq, { ...next, baseVersion: answer.version ?? null });
      return null;
    }
    const shown = change.data.serial;
    if (change.type !== "appointment" || !shown || !record.serial || !before) return null;
    if (serialLabel(change.data) === serialLabel(record) || before.base?.serial === shown) return null;
    return { name: text(record.patient_name), phone: text(record.patient_phone), date: text(record.date), from: String(serialLabel(change.data)), to: String(serialLabel(record)) };
  }

  /** The record was on the server under another uuid, such as a patient added on two devices. */
  private adopt(type: string, from: string, to: string) {
    const mine = this.db.get("records", keyOf(type, from));
    const there = this.db.get("records", keyOf(type, to));
    this.db.set("aliases", keyOf(type, from), { id: mine?.id ?? 0, to });
    for (const [key, alias] of this.db.rows("aliases")) {
      if (key.startsWith(`${type} `) && alias.to === from) this.db.set("aliases", key, { ...alias, to });
    }
    if (mine) {
      this.drop(mine);
      if (!there) this.put({ ...mine, uuid: to });
    }
    for (const change of this.lineOf(type, from)) this.db.set("outbox", change.seq, { ...change, uuid: to });

    for (const [field] of Object.entries(PARENTS).filter(([, parent]) => parent === type)) {
      for (const [, record] of this.db.rows("records")) {
        if (record.data[field] === from) this.put({ ...record, data: { ...record.data, [field]: to } });
      }
      for (const change of this.waiting()) {
        if (change.data[field] === from) this.db.set("outbox", change.seq, { ...change, data: { ...change.data, [field]: to } });
      }
    }
  }

  /** The server did not take the change. It stays in the line until the person decides. */
  refused(change: Waiting, answer: Json, conflict: boolean) {
    const line = this.lineOf(change.type, change.uuid);
    const last = line.at(-1) ?? change;
    line.filter((other) => other.seq !== change.seq).forEach((other) => this.db.set("outbox", other.seq, null));
    this.db.set("outbox", change.seq, {
      ...change,
      state: conflict ? "conflict" : "rejected",
      data: last.data,
      operation: last.operation,
      madeAt: last.madeAt,
      code: answer.code ?? null,
      message: answer.message ?? null,
      server: answer.record ? this.plain(change.type, answer.record) : null,
      serverVersion: answer.version ?? null,
    });
  }

  // The person's choice

  /** Sends it again, over the server's copy when there is one. */
  sendAgain(change: Waiting) {
    if (!canKeepMine(change)) return;
    this.db.set("outbox", change.seq, this.again(change));
    this.onQueued();
  }

  useServers(change: Waiting) {
    this.lineOf(change.type, change.uuid).forEach((other) => this.db.set("outbox", other.seq, null));
    const known = this.db.get("records", keyOf(change.type, change.uuid));
    if (known?.gone) this.put({ ...known, gone: false });
    this.write(change.type, change.uuid, change.server ?? {}, change.serverVersion ?? 0, known?.onlineId ?? null);
  }

  /** Forgets the change. A record the server never had goes too, with everything that was written for it. */
  discard(type: string, uuid: string) {
    this.lineOf(type, uuid).forEach((change) => this.db.set("outbox", change.seq, null));
    const record = this.db.get("records", keyOf(type, uuid));
    if (!record) return;

    if (type === "prescription") this.restoreShown(record);
    if (record.base !== null || record.version !== null) {
      this.put({ ...record, gone: false });
      if (record.base !== null) this.write(type, uuid, record.base, record.baseVersion ?? record.version ?? 0, record.onlineId);
      return;
    }
    this.drop(record);
    for (const child of this.waiting()) {
      if (!Object.keys(PARENTS).some((field) => PARENTS[field] === type && child.data[field] === uuid)) continue;
      // The money was taken, so a bill goes without the visit it was made for.
      if (child.type === "patient_bill") this.withoutVisit(child);
      else this.discard(child.type, child.uuid);
    }
  }

  private withoutVisit(change: Waiting) {
    const bill = this.byUuid(change.type, change.uuid);
    if (bill) this.put({ ...bill, data: { ...bill.data, appointment_uuid: null } });
    this.db.set("outbox", change.seq, { ...change, data: { ...change.data, appointment_uuid: null } });
  }

  /** The visit that was only shown as completed because of a prescription that is gone now. */
  private restoreShown(prescription: Rec) {
    const visit = this.byUuid("appointment", prescription.data.appointment_uuid);
    if (!visit?.base || this.lineOf("appointment", visit.uuid).length > 0) return;
    this.write("appointment", visit.uuid, visit.base, visit.baseVersion ?? 0, visit.onlineId);
  }

  /** What this person may see has changed, or this program has: only their own unsent work stays. */
  forgetReceived() {
    const waits = new Set(this.waiting().map((change) => keyOf(change.type, change.uuid)));
    for (const [key, record] of this.db.rows("records")) {
      if (record.id >= FIRST_LOCAL_ID && !this.db.get("aliases", key)) this.db.set("aliases", key, { id: record.id, to: record.uuid });
      if (!waits.has(key)) this.drop(record);
    }
  }

  // The last 90 days

  /** The patient a visit was booked for. A visit names them only by phone and name. */
  patientOf(visit: Json): Rec | null {
    const family = this.of("patient", "phone", mobile(visit.patient_phone) ?? visit.patient_phone);
    return family.find((patient) => lower(patient.data.name) === lower(visit.patient_name)) ?? null;
  }

  /** Lets go of patients not seen for long, with what belongs to them. Unsent work always stays. */
  prune() {
    const from = this.clock.dayAgo(KEEP_DAYS);
    const recent = (moment: unknown) => time(moment) >= Date.parse(from);
    const waits = new Set(this.waiting().flatMap((change) => [keyOf(change.type, change.uuid), keyOf("patient", text(change.data.patient_uuid))]));
    const seen = new Set<string>();

    for (const patient of this.all("patient")) {
      if (recent(patient.data.created_at) || recent(patient.data.updated_at) || waits.has(keyOf("patient", patient.uuid))) seen.add(patient.uuid);
    }
    for (const rx of this.all("prescription")) if (rx.data.status === "draft" || rx.data.date >= from) seen.add(rx.data.patient_uuid);
    for (const vital of this.all("vital")) if (recent(vital.data.recorded_at)) seen.add(vital.data.patient_uuid);
    for (const visit of this.all("appointment")) {
      const patient = this.patientOf(visit.data);
      if (patient && visit.data.date >= from) seen.add(patient.uuid);
    }

    const unneeded = [
      ...this.all("appointment").filter((visit) => visit.data.date < from && !seen.has(this.patientOf(visit.data)?.uuid ?? "")),
      ...this.all("prescription").filter((rx) => !seen.has(rx.data.patient_uuid)),
      ...this.all("vital").filter((vital) => !seen.has(vital.data.patient_uuid)),
      ...this.all("patient").filter((patient) => !seen.has(patient.uuid)),
      ...this.all("patient_bill").filter((bill) => !recent(bill.data.created_at)),
    ];
    for (const record of unneeded) if (!waits.has(keyOf(record.type, record.uuid))) this.drop(record);
  }

  /** Records whose patient is not here, although the server may know them. */
  strangers(): { uuids: string[]; visits: Rec[] } {
    const uuids = new Set<string>();
    for (const type of ["prescription", "vital"]) {
      for (const record of this.all(type)) if (!this.byUuid("patient", record.data.patient_uuid)) uuids.add(record.data.patient_uuid);
    }
    const from = addDays(this.clock.today, -KEEP_DAYS);
    const visits = this.all("appointment").filter((visit) => !visit.asked && visit.onlineId !== null && visit.data.date >= from && !this.patientOf(visit.data));
    return { uuids: [...uuids], visits };
  }

  /** The server does not know this patient, or not any more. */
  dropOrphans(patientUuid: string) {
    if (this.byUuid("patient", patientUuid)) return;
    for (const type of ["prescription", "vital"]) {
      for (const record of this.of(type, "patient_uuid", patientUuid)) if (this.lineOf(type, record.uuid).length === 0) this.drop(record);
    }
  }

  setAsked(visits: Rec[]) {
    for (const { type, uuid } of visits) {
      const visit = this.byUuid(type, uuid);
      if (visit) this.put({ ...visit, asked: true });
    }
  }

  count(): { waiting: number; problems: number } {
    const all = this.waiting();
    return { waiting: new Set(all.map((change) => keyOf(change.type, change.uuid))).size, problems: all.filter(isProblem).length };
  }
}
