import { blankToNull, int, lower, mobile, phonePattern, randomCode, serialLabel, seriesOf, text, type Json, type Rec } from "./data.ts";
import { idOf, pick, type Desk } from "./desk.ts";
import { time } from "./records.ts";

const DAYS = ["sunday", "monday", "tuesday", "wednesday", "thursday", "friday", "saturday"];

/** The server's `BookingCalendar::MAX_ADVANCE_DAYS`. */
const MOST_DAYS_AHEAD = 10;

const PATIENT = ["patient_gender", "patient_dob", "patient_weight", "patient_height", "patient_blood_group", "reason"];
const AGE = ["patient_age", "patient_age_months", "patient_age_days"];

const clock = (value: unknown): string | null => (value ? String(value).slice(0, 5) : null);
const minutes = (value: unknown): number => Number(String(value).slice(0, 2)) * 60 + Number(String(value).slice(3, 5));
const number = (value: unknown): number | null => (text(value) === "" ? null : Number(value));

/** The order of the day: serials first, regular patients before reports. */
const byDay = (a: Rec, b: Rec): number =>
  a.data.date.localeCompare(b.data.date) ||
  Number(!a.data.serial) - Number(!b.data.serial) ||
  seriesOf(a.data.visit_type).localeCompare(seriesOf(b.data.visit_type)) ||
  int(a.data.serial) - int(b.data.serial) ||
  time(a.data.created_at) - time(b.data.created_at) ||
  a.id - b.id;

const newestDay = (a: Rec, b: Rec): number => b.data.date.localeCompare(a.data.date) || time(b.data.created_at) - time(a.data.created_at) || b.id - a.id;

export class VisitsDesk {
  private readonly desk: Desk;

  constructor(desk: Desk) {
    this.desk = desk;
  }

  private get records() {
    return this.desk.records;
  }

  all(): Rec[] {
    return this.records.all("appointment");
  }

  show(visit: Rec): Json {
    const { data } = visit;
    const waits = this.records.lineOf("appointment", visit.uuid).length > 0;
    const chamber = this.desk.chamber(data.chamber_id);
    return {
      id: idOf(visit),
      doctor_id: this.desk.isClinic ? (chamber?.doctor_id ?? null) : this.desk.doctorId,
      chamber_name: chamber?.name ?? null,
      doctor_name: chamber?.doctor_name ?? null,
      patient_email: null,
      ...pick(data, ["reference", "chamber_id", "patient_name", "patient_phone", "patient_dob", "patient_gender", "patient_blood_group", "reason", "date", "serial", "status", "created_at"]),
      ...Object.fromEntries([...AGE, "session"].map((key) => [key, int(data[key])])),
      patient_weight: number(data.patient_weight),
      patient_height: number(data.patient_height),
      expected_time: clock(data.expected_time),
      visit_type: data.visit_type ?? "new",
      serial_label: data.serial ? serialLabel(data) : null,
      follow_up_of_id: null,
      // The server may give another one when somebody else took it meanwhile.
      serial_temporary: Boolean(data.serial) && waits && visit.base?.serial !== data.serial,
    };
  }

  list(query: Json): { data: Json[]; meta: Json } {
    const { today } = this.desk;
    const search = lower(query.search);
    const [from, to] = query.from && query.to && query.from > query.to ? [query.to, query.from] : [query.from, query.to];
    const view = query.view ?? "today";
    const found = this.all().filter(({ data }) => {
      if (from || to) {
        if ((from && data.date < from) || (to && data.date > to)) return false;
      } else if ((view === "today" && data.date !== today) || (view === "upcoming" && data.date <= today) || (view === "past" && data.date >= today)) {
        return false;
      }
      return (
        (!query.doctor_id || this.desk.chamber(data.chamber_id)?.doctor_id === int(query.doctor_id)) &&
        (!query.chamber_id || data.chamber_id === int(query.chamber_id)) &&
        (!query.status || data.status === query.status) &&
        (!query.visit_type || (data.visit_type ?? "new") === query.visit_type) &&
        (search === "" || lower(data.patient_name).includes(search) || lower(data.patient_phone).startsWith(search) || lower(data.reference).startsWith(search))
      );
    });
    found.sort(view === "past" && !from && !to ? newestDay : byDay);
    const page = this.desk.page(found, query, 20);
    return { ...page, data: page.data.map((visit) => this.show(visit)) };
  }

  stats(): Json {
    const { today } = this.desk;
    const count = (test: (data: Json) => boolean) => this.all().filter((visit) => test(visit.data)).length;
    return {
      today: count((data) => data.date === today && data.status !== "cancelled"),
      pending: count((data) => data.status === "pending"),
      upcoming: count((data) => data.date > today && data.status !== "cancelled"),
      completed: count((data) => data.status === "completed"),
    };
  }

  /** Visits booked on a phone, of one person or of all who share it, and those the given prescriptions were written for. */
  ofPatient(phone: string | null, name: string | null, written: Set<string>): Json[] {
    const wanted = phone ? (mobile(phone) ?? phone) : null;
    return this.all()
      .filter(({ uuid, data }) => written.has(uuid) || (wanted !== null && data.patient_phone === wanted && (name === null || lower(data.patient_name) === lower(name))))
      .sort(newestDay)
      .slice(0, 100)
      .map((visit) => this.show(visit));
  }

  // Opening hours

  private sessions(chamber: Json, date: string): Json[] {
    const weekday = DAYS[new Date(`${date}T00:00:00Z`).getUTCDay()];
    const day = (chamber.schedule ?? []).find((row: Json) => row.day === weekday && row.is_open);
    if (!day) return [];
    return day.sessions?.length > 0 ? day.sessions : [{ opens_at: day.opens_at, closes_at: day.closes_at, limit: chamber.daily_limit }];
  }

  private isOver(session: Json, date: string): boolean {
    return date === this.desk.today && this.desk.engine.clock.hour >= String(session.closes_at).slice(0, 5);
  }

  private expectedTime(chamber: Json, date: string, position: number, session: number): string | null {
    const sessions = this.sessions(chamber, date);
    const open = sessions[session] ?? sessions[0];
    if (!open) return null;
    const slot = int(chamber.slot_minutes);
    const opens = minutes(open.opens_at);
    const at = Math.min(opens + (position - 1) * slot, Math.max(opens, minutes(open.closes_at) - slot));
    return `${String(Math.floor(at / 60)).padStart(2, "0")}:${String(at % 60).padStart(2, "0")}:00`;
  }

  private ofDay(chamberId: number, date: string): Rec[] {
    return this.records.of("appointment", "date", date).filter((visit) => visit.data.chamber_id === chamberId);
  }

  availability(chamberId: number): Json[] | null {
    const chamber = this.desk.chamber(chamberId);
    if (!chamber) return null;
    const limit = int(chamber.daily_limit);
    const days: Json[] = [];
    for (let ahead = 0; ahead <= Math.min(int(chamber.advance_days), MOST_DAYS_AHEAD); ahead++) {
      const date = this.desk.engine.clock.dayAgo(-ahead);
      const sessions = this.sessions(chamber, date)
        .map((session, index) => ({ ...session, index }))
        .filter((session) => !this.isOver(session, date))
        .map(({ index, ...session }) => ({ index, ...pick(session, ["opens_at", "closes_at"]) }));
      if (sessions.length === 0) continue;
      const taken = this.ofDay(chamberId, date).filter(({ data }) => seriesOf(data.visit_type) === "regular" && data.status !== "cancelled").length;
      days.push({ date, taken, limit, full: limit > 0 && taken >= limit, sessions });
    }
    return days;
  }

  // Changes

  private checked(body: Json): { chamber: Json; phone: string } {
    const chamber = this.desk.chamber(body.chamber_id);
    if (!chamber) throw this.desk.refusal("chamber_inactive", "chamber_id");
    if (!blankToNull(body.patient_name)) throw this.desk.refusal("name_needed", "patient_name");
    if (text(body.patient_name).length > 120) throw this.desk.refusal("too_long", "patient_name");
    if (text(body.reason).length > 500) throw this.desk.refusal("too_long", "reason");
    if (!phonePattern.test(text(body.patient_phone))) throw this.desk.refusal("phone_wrong", "patient_phone");
    if (!["female", "male", "other"].includes(body.patient_gender)) throw this.desk.refusal("gender_needed", "patient_gender");
    return { chamber, phone: mobile(body.patient_phone) ?? text(body.patient_phone).replace(/\D/g, "") };
  }

  private session(chamber: Json, date: string, wanted: unknown): number {
    const sessions = this.sessions(chamber, date);
    if (wanted !== null && wanted !== undefined) {
      if (sessions.length > 0 && int(wanted) >= sessions.length) throw this.desk.refusal("session_gone", "session");
      return int(wanted);
    }
    const next = sessions.findIndex((session) => !this.isOver(session, date));
    return next < 0 ? Math.max(0, sessions.length - 1) : next;
  }

  private notTwice(chamberId: number, date: string, phone: string, type: string, except: string | null = null) {
    const twice = this.ofDay(chamberId, date).some(
      ({ uuid, data }) => uuid !== except && data.patient_phone === phone && seriesOf(data.visit_type) === seriesOf(type) && data.status !== "cancelled",
    );
    if (twice) throw this.desk.refusal("already_booked", "patient_phone");
  }

  private written(body: Json, chamber: Json, phone: string): Json {
    return {
      ...pick(body, PATIENT),
      ...Object.fromEntries(AGE.map((key) => [key, int(body[key])])),
      chamber_id: chamber.id,
      patient_name: text(body.patient_name),
      patient_phone: phone,
      date: String(body.date),
    };
  }

  private serial(visit: Json, chamber: Json, except: string | null = null): Json {
    this.desk.needsSerials();
    const series = seriesOf(visit.visit_type);
    const given = this.ofDay(chamber.id, visit.date).filter(({ uuid, data }) => uuid !== except && data.serial && seriesOf(data.visit_type) === series);
    const seated = given.filter(({ data }) => int(data.session) === int(visit.session)).length;
    return {
      serial: Math.max(0, ...given.map(({ data }) => int(data.serial))) + 1,
      expected_time: series === "regular" ? this.expectedTime(chamber, visit.date, seated + 1, int(visit.session)) : null,
    };
  }

  async book(body: Json): Promise<Rec> {
    this.desk.needs(this.desk.can("appointments.book"));
    this.desk.needsSerials();
    const status = body.status ?? "pending";
    if (status !== "pending") this.desk.needs(this.desk.can("appointments.status"));
    const { chamber, phone } = this.checked(body);
    if (chamber.is_active === false) throw this.desk.refusal("chamber_inactive", "chamber_id");
    if (String(body.date) < this.desk.today) throw this.desk.refusal("past_date", "date");
    const type = body.visit_type ?? "new";
    const session = this.session(chamber, String(body.date), body.session);

    return this.desk.change(() => {
      this.notTwice(chamber.id, String(body.date), phone, type);
      const data: Json = { ...this.written(body, chamber, phone), reference: `APT-${randomCode(8)}`, session, visit_type: type, serial: null, expected_time: null, status, source: "web" };
      if (status === "confirmed" || status === "completed") Object.assign(data, this.serial(data, chamber));
      return this.records.save("appointment", data);
    });
  }

  /** The server's `UpdateAppointmentAction`. */
  async edit(visit: Rec, body: Json): Promise<Rec> {
    this.desk.needs(this.desk.can("appointments.book"));
    const { chamber, phone } = this.checked(body);
    return this.desk.change(() => {
      const now = this.records.byUuid("appointment", visit.uuid) ?? visit;
      const before = now.data;
      const date = String(body.date);
      const type = body.visit_type ?? before.visit_type ?? "new";
      const status = body.status ?? before.status;
      const hadSerial = before.status === "confirmed" || before.status === "completed";
      const isMoved = chamber.id !== before.chamber_id || date !== before.date;
      const isOtherSeries = seriesOf(type) !== seriesOf(before.visit_type);
      if (isMoved && date < this.desk.today) throw this.desk.refusal("past_date", "date");
      const isReopened = before.status === "cancelled";
      if (status !== "cancelled" && (isMoved || isOtherSeries || isReopened || phone !== before.patient_phone)) this.notTwice(chamber.id, date, phone, type, now.uuid);
      if (status !== before.status && status !== "cancelled") this.desk.needs(this.desk.can("appointments.status"));

      const current = int(before.session);
      const session = !isMoved && (body.session === null || body.session === undefined) ? current : this.session(chamber, date, body.session);
      const data: Json = { ...before, ...this.written(body, chamber, phone), session, visit_type: type, status };
      if (status === "pending") Object.assign(data, { serial: null, expected_time: null });
      else if (status === "cancelled") {
        // Its serial belongs to the old day, so it must not come back when the visit is reopened.
        if (isMoved || isOtherSeries || session !== current) Object.assign(data, { serial: null, expected_time: null });
      } else if ((!hadSerial && !data.serial) || isMoved || isOtherSeries || session !== current) Object.assign(data, this.serial(data, chamber, now.uuid));
      return this.records.save("appointment", data, now.uuid);
    });
  }

  async setStatus(visit: Rec, status: string): Promise<Rec> {
    this.desk.needs(this.desk.can(status === "cancelled" ? "appointments.book" : "appointments.status"));
    if (visit.data.status === status) return visit;
    return this.desk.change(() => {
      const now = this.records.byUuid("appointment", visit.uuid) ?? visit;
      // The patient may have booked again since this one was cancelled.
      if (now.data.status === "cancelled" && status !== "cancelled") this.notTwice(now.data.chamber_id, now.data.date, now.data.patient_phone, now.data.visit_type ?? "new", now.uuid);
      const data: Json = { ...now.data, status };
      if (status === "pending") Object.assign(data, { serial: null, expected_time: null });
      const chamber = this.desk.chamber(data.chamber_id);
      if (status === "confirmed" && !data.serial && chamber) Object.assign(data, this.serial(data, chamber, now.uuid));
      return this.records.save("appointment", data, now.uuid);
    });
  }

  // Queue

  private queue(chamberId: number): Rec[] {
    return this.ofDay(chamberId, this.desk.today)
      .filter(({ data }) => data.serial && ["confirmed", "completed"].includes(data.status))
      .sort(byDay);
  }

  roster(chamberId: number): Json[] {
    return this.queue(chamberId).map((visit) => {
      const row = this.show(visit);
      return { ...pick(row, ["id", "visit_type", "patient_name", "status", "expected_time", "serial_temporary"]), serial: row.serial_label, called_at: visit.called };
    });
  }

  queueState(chamberId: number): Json {
    const visits = this.queue(chamberId);
    const now = this.lastCalled(visits);
    const waiting = visits.filter((visit) => visit.called === null && visit.data.status === "confirmed");
    const next = (series: string) => waiting.filter(({ data }) => seriesOf(data.visit_type) === series).slice(0, 3).map(({ data }) => serialLabel(data));
    return {
      now: now ? serialLabel(now.data) : null,
      next: next("regular"),
      next_reports: next("report"),
      waiting: waiting.length,
      served: visits.filter((visit) => visit.called !== null).length,
      called_at: now?.called ?? null,
    };
  }

  private lastCalled(visits: Rec[]): Rec | null {
    return visits.reduce<Rec | null>((last, visit) => (visit.called !== null && (last === null || time(visit.called) >= time(last.called)) ? visit : last), null);
  }

  call(chamberId: number, which: { visit?: Rec | null; series?: string | null; again?: boolean }): Promise<void> {
    this.desk.needs(this.desk.can("appointments.status"));
    return this.desk.db.change(() => {
      const visits = this.queue(chamberId);
      let next: Rec | null | undefined;
      if (which.again) next = this.lastCalled(visits);
      else if (which.visit !== undefined) {
        next = visits.find((visit) => visit.uuid === which.visit?.uuid);
        if (!next) throw this.desk.refusal("cannot_call", "appointment");
      } else {
        next = visits.find((visit) => visit.called === null && visit.data.status === "confirmed" && (!which.series || seriesOf(visit.data.visit_type) === which.series));
      }
      if (next) this.records.setCalled(next, this.desk.engine.clock.iso);
    });
  }

  /** Who was called is kept in case the internet goes away. */
  learnCalled(rows: Json[]): Promise<void> {
    return this.desk.db.change(() => {
      for (const row of rows) {
        const visit = this.records.find("appointment", row.id);
        if (visit && visit.called !== (row.called_at ?? null)) this.records.setCalled(visit, row.called_at ?? null);
      }
    });
  }

  ofToday(): Rec[] {
    return [...this.records.of("appointment", "date", this.desk.today)].sort(byDay);
  }

  sorted(from: string, to: string): Rec[] {
    return this.all()
      .filter(({ data }) => data.date >= from && data.date <= to && data.status !== "cancelled")
      .sort(byDay);
  }
}
