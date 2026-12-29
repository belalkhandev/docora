import { ageLabel, emptyContent, followUpDay, int, isBlankContent, itemsOf, listOf, lower, mobile, randomCode, text, type Json, type Rec } from "./data.ts";
import { idOf, pick, type Desk } from "./desk.ts";
import type { ListsDesk } from "./lists.ts";
import type { PatientsDesk } from "./patients.ts";
import { newestFirst } from "./records.ts";
import { withKnownAllergies } from "../lib/prescription/allergies.ts";

export class RxDesk {
  private readonly desk: Desk;
  private readonly patients: PatientsDesk;
  private readonly lists: ListsDesk;

  constructor(desk: Desk, patients: PatientsDesk, lists: ListsDesk) {
    this.desk = desk;
    this.patients = patients;
    this.lists = lists;
  }

  private get records() {
    return this.desk.records;
  }

  all(): Rec[] {
    return this.records.all("prescription");
  }

  /** The day it was saved is over, so it can no longer be changed. */
  private isLocked(data: Json): boolean {
    return data.status === "finalized" && Boolean(data.finalized_at) && this.desk.engine.clock.dayOf(data.finalized_at) < this.desk.today;
  }

  /** `id` is the one that was asked for: a page keeps the id it was opened with. */
  document(rx: Rec, id: number | null = idOf(rx)): Json | null {
    const { data } = rx;
    const patient = this.records.byUuid("patient", data.patient_uuid);
    if (!patient || rx.partial) return null;
    const custom = data.content?.custom;
    return {
      id,
      ...pick(data, ["number", "status", "revision", "lock_version", "chamber_id", "date", "created_at", "finalized_at", "void_reason", "submitted_at", "ref"]),
      patient: this.patients.show(patient),
      appointment_id: idOf(this.records.byUuid("appointment", data.appointment_uuid)),
      content: { ...emptyContent(), ...data.content, custom: Array.isArray(custom) ? {} : (custom ?? {}) },
      amends_id: idOf(this.records.byUuid("prescription", data.amends_uuid)),
      follow_up_of_id: idOf(this.records.byUuid("prescription", data.follow_up_of_uuid)),
      locked: this.isLocked(data),
      verify_url: `${this.desk.site}/rx/${rx.uuid}`,
    };
  }

  // What is printed around it

  chambers(): Json[] {
    const letterheads = this.desk.profile.pad?.letterheads ?? {};
    return this.desk.chambers.map((chamber) => ({ ...chamber, letterhead: letterheads[chamber.id] ?? null }));
  }

  context(): Json {
    const specialty = this.desk.db.meta<Json>("specialty");
    return {
      settings: this.lists.settings(),
      packs: specialty?.packs ?? this.desk.profile.packs ?? [],
      findings: specialty?.findings ?? {},
      chambers: this.chambers(),
      doctor: this.desk.profile.pad.doctor,
    };
  }

  // Lists

  private summary(rx: Rec, withChamber: boolean): Json {
    const { data } = rx;
    const patient = this.records.byUuid("patient", data.patient_uuid);
    const follows = this.records.byUuid("prescription", data.follow_up_of_uuid);
    const next = [...this.records.of("prescription", "follow_up_of_uuid", rx.uuid)].filter((other) => other.data.status !== "voided").sort(newestFirst)[0];
    return {
      id: idOf(rx),
      ...pick(data, ["number", "status", "revision", "date", "created_at", "finalized_at", "submitted_at"]),
      patient: patient ? pick(this.patients.show(patient), ["id", "name", "code", "phone", "age", "gender"]) : { id: 0, name: "", code: "", phone: null, age: null, gender: null },
      diagnoses: itemsOf(data.content, "diagnoses").map((row) => text(row.text)),
      chamber_name: withChamber ? (this.desk.chamber(data.chamber_id)?.name ?? null) : null,
      follow_up_date: followUpDay(data.content, data.date),
      follow_up_of_id: idOf(follows),
      follow_up_of_number: follows?.data.number ?? null,
      follow_up_id: idOf(next),
    };
  }

  ofPatients(patients: Rec[]): Rec[] {
    return patients.flatMap((patient) => this.records.of("prescription", "patient_uuid", patient.uuid)).sort(newestFirst);
  }

  summaries(rows: Rec[]): Json[] {
    return rows.slice(0, 100).map((rx) => this.summary(rx, true));
  }

  list(query: Json): { data: Json[]; meta: Json } {
    const search = lower(query.search);
    const isSubmitted = query.submitted === undefined || query.submitted === null ? null : [true, 1, "1", "true"].includes(query.submitted);
    const found = this.all()
      .filter((rx) => {
        const { data } = rx;
        if (query.status && data.status !== query.status) return false;
        if (query.chamber_id && data.chamber_id !== int(query.chamber_id)) return false;
        if ((query.from && data.date < query.from) || (query.to && data.date > query.to)) return false;
        if (isSubmitted === true && !(data.status === "draft" && data.submitted_at)) return false;
        if (isSubmitted === false && data.submitted_at) return false;
        if (search === "" || lower(data.number).startsWith(search) || lower(data.ref) === search) return true;
        const patient = this.records.byUuid("patient", data.patient_uuid);
        return patient !== null && this.patients.matches(patient, search);
      })
      .sort(newestFirst);
    const page = this.desk.page(found, query, 12);
    return { ...page, data: page.data.map((rx) => this.summary(rx, this.desk.chambers.length > 1)) };
  }

  overview(): Json {
    const { clock } = this.desk.engine;
    const month = this.desk.today.slice(0, 7);
    const count = (test: (data: Json) => boolean) => this.all().filter((rx) => test(rx.data)).length;
    const savedOn = (data: Json) => (data.status === "finalized" && data.finalized_at ? clock.dayOf(data.finalized_at) : "");
    return {
      drafts: count((data) => data.status === "draft"),
      finalized_today: count((data) => savedOn(data) === this.desk.today),
      finalized_this_month: count((data) => savedOn(data).startsWith(month)),
      voided: count((data) => data.status === "voided"),
    };
  }

  /** How many were saved in a month, "2026-12". */
  savedIn(month: string): number {
    return this.all().filter(({ data }) => data.status === "finalized" && data.finalized_at && this.desk.engine.clock.dayOf(data.finalized_at).startsWith(month)).length;
  }

  byCode(code: string): Rec | null {
    const uuid = /\/rx\/([0-9a-f-]{36})/i.exec(code)?.[1]?.toLowerCase();
    if (uuid) return this.records.byUuid("prescription", uuid);
    const wanted = lower(code);
    return this.all().find((rx) => lower(rx.data.ref) === wanted) ?? this.all().find((rx) => lower(rx.data.number) === wanted) ?? null;
  }

  // Writing

  async start(visit: Rec | null, known: Rec | null, chamberId: unknown): Promise<Rec> {
    this.desk.needs(this.desk.can("prescriptions.draft"));
    return this.desk.change(() => {
      const patient = known ?? this.patients.findOrAdd(this.patientOf((visit as Rec).data));
      const [field, of] = visit ? ["appointment_uuid", visit.uuid] : ["patient_uuid", patient.uuid];
      const draft = [...this.records.of("prescription", field, of)].filter((rx) => rx.data.status === "draft").sort((a, b) => -newestFirst(a, b))[0];
      return (
        draft ??
        this.add({
          patient_uuid: patient.uuid,
          appointment_uuid: visit?.uuid ?? null,
          chamber_id: chamberId ?? visit?.data.chamber_id ?? null,
          content: this.withAllergiesOf(patient, this.firstContent(patient)),
        })
      );
    });
  }

  private add(data: Json): Rec {
    return this.records.save("prescription", {
      appointment_uuid: null,
      amends_uuid: null,
      follow_up_of_uuid: null,
      number: null,
      status: "draft",
      revision: 1,
      lock_version: 1,
      date: this.desk.today,
      submitted_at: null,
      finalized_at: null,
      void_reason: null,
      ref: randomCode(8),
      ...data,
    });
  }

  private patientOf(visit: Json): Json {
    const age = [
      ["patient_age", "y"],
      ["patient_age_months", "m"],
      ["patient_age_days", "d"],
    ]
      .filter(([key]) => int(visit[key]) > 0)
      .map(([key, unit]) => `${visit[key]}${unit}`)
      .join(" ");
    const measure = (value: unknown) => (text(value) === "" ? null : String(Number(value)));
    return {
      name: visit.patient_name,
      phone: mobile(visit.patient_phone) ?? visit.patient_phone,
      age: visit.patient_dob ? ageLabel(visit.patient_dob, this.desk.today) : age || "0y",
      gender: visit.patient_gender,
      blood_group: visit.patient_blood_group ?? null,
      date_of_birth: visit.patient_dob ?? null,
      weight: measure(visit.patient_weight),
      height: measure(visit.patient_height),
      allergies: null,
      conditions: null,
    };
  }

  /** What a new prescription starts with: the history on the last one, or the patient's allergies and conditions. */
  private firstContent(patient: Rec): Json {
    const content = emptyContent();
    const last = this.ofPatients([patient]).find((rx) => rx.data.status === "finalized")?.data.content;
    if (last) {
      Object.assign(content.history, last.history);
      if (last.gynaeHistory) content.gynaeHistory = last.gynaeHistory;
      content.bodyMetrics = { activity_level: last.bodyMetrics?.activity_level ?? "", ideal_weight_unit: last.bodyMetrics?.ideal_weight_unit ?? "kg" };
    } else {
      const entries = (list: unknown) => listOf(list).map((line) => ({ text: line, note: "" }));
      content.history.allergies = entries(patient.data.allergies);
      content.history.conditions = entries(patient.data.conditions);
    }
    Object.assign(content.vitals, { weight: text(patient.data.weight), height: text(patient.data.height) });
    return structuredClone(content);
  }

  private withAllergiesOf(patient: Rec | null, content: Json): Json {
    const history = { ...emptyContent().history, ...content.history };
    return { ...content, history: { ...history, allergies: withKnownAllergies(history.allergies, listOf(patient?.data.allergies)) } };
  }

  private mayEdit({ data }: Rec) {
    if (data.status === "voided") throw this.desk.refusal("rx_locked", null, {}, 409);
    if (this.isLocked(data)) throw this.desk.refusal("rx_locked_day", null, {}, 409);
    this.desk.needs(this.desk.isDoctor || data.status === "draft");
  }

  private write(rx: Rec, values: Json): Rec {
    return this.records.save("prescription", { ...rx.data, ...values, lock_version: int(rx.data.lock_version) + 1 }, rx.uuid);
  }

  /** The newest of it, read again when the change has its turn. */
  private now(rx: Rec): Rec {
    return this.records.byUuid("prescription", rx.uuid) ?? rx;
  }

  isStale(rx: Rec, body: Json): boolean {
    return this.now(rx).data.lock_version !== body.lock_version;
  }

  async save(rx: Rec, body: Json): Promise<Rec> {
    this.desk.needs(this.desk.can("prescriptions.draft"));
    return this.desk.change(() => {
      const now = this.now(rx);
      this.mayEdit(now);
      if (now.data.lock_version !== body.lock_version) throw this.desk.refusal("rx_conflict", null, {}, 409);
      return this.write(now, { content: { ...emptyContent(), ...body.content }, chamber_id: body.chamber_id ?? null, date: body.date });
    });
  }

  async finalize(rx: Rec): Promise<Rec> {
    this.desk.needs(this.desk.isDoctor);
    await this.desk.db.lists();
    return this.desk.change(() => {
      const now = this.now(rx);
      const { data } = now;
      this.mayEdit(now);
      if (isBlankContent(data.content)) throw this.desk.refusal("rx_empty", "content");
      const number = data.number ?? this.number(int(data.revision, 1));
      const saved = this.write(now, { status: "finalized", number, finalized_at: this.desk.engine.clock.iso });
      if (data.status === "draft") this.settle(data, number);
      this.lists.remember(data.content);
      return saved;
    });
  }

  /** On paper at once, so it never changes: this browser's own code keeps two devices from giving the same number. */
  private number(revision: number): string {
    return `RX-${this.desk.engine.code}-${String(this.desk.db.count("rx_number")).padStart(6, "0")}${revision > 1 ? `-R${revision}` : ""}`;
  }

  /** The server does the same when it gets the prescription, so this is only shown here and not sent. */
  private settle(data: Json, number: string) {
    const original = this.records.byUuid("prescription", data.amends_uuid);
    if (original) this.records.save("prescription", { ...original.data, status: "voided", void_reason: `Amended by ${number}` }, original.uuid, false);
    const visit = this.records.byUuid("appointment", data.appointment_uuid);
    if (visit?.data.status === "confirmed") this.records.save("appointment", { ...visit.data, status: "completed" }, visit.uuid, false);
  }

  async followUp(rx: Rec): Promise<Rec> {
    this.desk.needs(this.desk.isDoctor);
    return this.desk.change(() => {
      const original = this.now(rx);
      if (original.data.status !== "finalized") throw this.desk.refusal("only_saved_follow_up", "status");
      const draft = this.records.of("prescription", "follow_up_of_uuid", original.uuid).find((other) => other.data.status === "draft");
      return (
        draft ??
        this.add({
          patient_uuid: original.data.patient_uuid,
          chamber_id: original.data.chamber_id,
          follow_up_of_uuid: original.uuid,
          content: this.withAllergiesOf(this.records.byUuid("patient", original.data.patient_uuid), { ...structuredClone(original.data.content), followUp: emptyContent().followUp }),
        })
      );
    });
  }

  /** Whether a prescription was saved for a visit already. */
  isWritten(visit: Rec): boolean {
    return this.records.of("prescription", "appointment_uuid", visit.uuid).some((rx) => rx.data.status === "finalized");
  }

}
