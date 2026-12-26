import { ageLabel, blankToNull, followUpDay, hasVitals, listOf, lower, mobile, phonePattern, text, type Json, type Rec } from "./data.ts";
import { idOf, pick, type Desk } from "./desk.ts";
import { newestFirst, time } from "./records.ts";

const MOST: Record<string, number> = { age: 30, weight: 10, city: 80, address: 255, guardian_name: 120, notes: 2000 };

/** Digits after the point, without the zeros at the end. */
const short = (value: number, digits: number) => String(Number(value.toFixed(digits)));

export class PatientsDesk {
  private readonly desk: Desk;

  constructor(desk: Desk) {
    this.desk = desk;
  }

  private get records() {
    return this.desk.records;
  }

  show(patient: Rec): Json {
    const { data } = patient;
    const texts = ["weight", "blood_group", "date_of_birth", "height"].map((key) => [key, blankToNull(data[key])]);
    return {
      id: idOf(patient),
      code: data.code ?? "",
      ...pick(data, ["name", "phone", "gender", "email", "city", "address", "guardian_name", "guardian_phone", "notes"]),
      ...Object.fromEntries(texts),
      age: data.date_of_birth ? ageLabel(data.date_of_birth, this.desk.today) : (data.age ?? null),
      allergies: listOf(data.allergies),
      conditions: listOf(data.conditions),
    };
  }

  private writtenFor(patient: Rec): Rec[] {
    return this.records.of("prescription", "patient_uuid", patient.uuid).filter((rx) => rx.data.status !== "voided");
  }

  /** With how often and when they were last seen. */
  row(patient: Rec): Json {
    const written = this.writtenFor(patient);
    return { ...this.show(patient), visits: written.length, last_visit: written.reduce<string | null>((last, rx) => (last === null || rx.data.date > last ? rx.data.date : last), null) };
  }

  matches(patient: Rec, search: string): boolean {
    const { name, phone, code } = patient.data;
    return search === "" || lower(name).includes(search) || lower(phone).startsWith(search) || lower(code).startsWith(search);
  }

  /** Asked to come back in the last 30 days, or today, and nothing was written for them since. */
  private isDue(patient: Rec): boolean {
    const last = [...this.writtenFor(patient)].sort(newestFirst)[0];
    if (last?.data.status !== "finalized") return false;
    const due = followUpDay(last.data.content, last.data.date);
    return due !== null && due >= this.desk.engine.clock.dayAgo(30) && due <= this.desk.today;
  }

  list(query: Json): { data: Json[]; meta: Json } {
    const search = lower(query.search);
    const isDueOnly = [true, 1, "1", "true"].includes(query.follow_up_due);
    const seen = (patient: Rec) => this.writtenFor(patient).reduce((last, rx) => Math.max(last, time(rx.data.created_at)), 0) || time(patient.data.created_at);
    const found = this.records
      .all("patient")
      .filter((patient) => this.matches(patient, search) && (!isDueOnly || this.isDue(patient)))
      .map((patient) => ({ patient, at: seen(patient) }))
      .sort((a, b) => b.at - a.at || b.patient.id - a.patient.id);
    const page = this.desk.page(found, query, 20);
    return { ...page, data: page.data.map(({ patient }) => this.row(patient)) };
  }

  search(query: Json): Json[] {
    const search = lower(query.q);
    return this.records
      .all("patient")
      .filter((patient) => this.matches(patient, search))
      .sort(newestFirst)
      .slice(0, 10)
      .map((patient) => this.show(patient));
  }

  /** Everyone added on the same phone, the account holder first. */
  home(patient: Rec): Rec[] {
    const phone = text(patient.data.phone);
    if (phone === "") return [patient];
    return [...this.records.of("patient", "phone", phone)].sort((a, b) => -newestFirst(a, b));
  }

  vitals(patient: Rec): Json[] {
    const plain = (value: unknown) => this.desk.engine.clock.plain(String(value));
    const added = this.records.of("vital", "patient_uuid", patient.uuid).map((vital) => ({
      id: idOf(vital),
      prescription_id: null,
      recorded_at: plain(vital.data.recorded_at ?? vital.data.created_at),
      vitals: vital.data.vitals,
    }));
    const written = this.records
      .of("prescription", "patient_uuid", patient.uuid)
      .filter((rx) => rx.data.status === "finalized" && hasVitals(rx.data.content?.vitals))
      .map((rx) => ({
        id: null,
        prescription_id: idOf(rx),
        recorded_at: `${rx.data.date} ${plain(rx.data.finalized_at ?? rx.data.created_at).slice(11)}`,
        vitals: rx.data.content.vitals,
      }));
    return [...added, ...written].sort((a, b) => b.recorded_at.localeCompare(a.recorded_at)).slice(0, 100);
  }

  // Changes

  private checked(body: Json): Json {
    const name = blankToNull(body.name);
    const phone = blankToNull(body.phone);
    const birth = blankToNull(body.date_of_birth);
    const height = blankToNull(body.height);
    const email = blankToNull(body.email);
    if (!name) throw this.desk.refusal("name_needed", "name");
    if (name.length > 120) throw this.desk.refusal("too_long", "name");
    if (!["female", "male", "other"].includes(body.gender)) throw this.desk.refusal("gender_needed", "gender");
    for (const field of ["phone", "guardian_phone"]) {
      const written = blankToNull(body[field]);
      if (written && !phonePattern.test(written)) throw this.desk.refusal("phone_wrong", field);
    }
    if (birth && birth > this.desk.today) throw this.desk.refusal("birth_future", "date_of_birth");
    if (height && !(Number(height) >= 30 && Number(height) <= 272)) throw this.desk.refusal("height_wrong", "height");
    if (email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) throw this.desk.refusal("email_wrong", "email");
    for (const [field, most] of Object.entries(MOST)) if (text(body[field]).length > most) throw this.desk.refusal("too_long", field);

    const lines = (list: unknown) => {
      const clean = [...new Set(listOf(list).map(text).filter(Boolean))];
      return clean.length > 0 ? clean : null;
    };
    return {
      name,
      phone: phone ? (mobile(phone) ?? blankToNull(phone.replace(/\D/g, ""))) : null,
      age: birth ? ageLabel(birth, this.desk.today) : blankToNull(body.age),
      gender: body.gender,
      blood_group: blankToNull(body.blood_group),
      date_of_birth: birth,
      weight: blankToNull(body.weight),
      height,
      allergies: lines(body.allergies),
      conditions: lines(body.conditions),
      email,
      ...Object.fromEntries(["city", "address", "guardian_name", "notes"].map((key) => [key, blankToNull(body[key])])),
      guardian_phone: blankToNull(text(body.guardian_phone).replace(/\D/g, "")),
    };
  }

  async create(body: Json): Promise<Json> {
    this.desk.needs(this.desk.can("patients.manage"));
    const data = this.checked(body);
    return this.show(await this.desk.change(() => this.findOrAdd(data)));
  }

  /** The same phone and name is the same person, as on the server. */
  findOrAdd(data: Json): Rec {
    const known = data.phone ? this.records.of("patient", "phone", data.phone).find((patient) => lower(patient.data.name) === lower(data.name)) : undefined;
    if (known) return known;
    const number = this.desk.db.count("patient_number");
    return this.records.save("patient", { ...data, code: `PT-${this.desk.engine.code}-${String(number).padStart(4, "0")}` });
  }

  async update(patient: Rec, body: Json): Promise<Json> {
    this.desk.needs(this.desk.can("patients.manage"));
    const data = this.checked(body);
    return this.show(
      await this.desk.change(() => {
        const now = this.records.byUuid("patient", patient.uuid) ?? patient;
        return this.records.save("patient", { ...now.data, ...data }, now.uuid);
      }),
    );
  }

  async addVitals(patient: Rec, body: Json): Promise<Json> {
    this.desk.needs(this.desk.can("patients.manage"));
    const vitals = this.checkedVitals(body);
    return this.desk.change(() => {
      const vital = this.records.save("vital", { patient_uuid: patient.uuid, recorded_at: this.desk.engine.clock.iso, vitals });
      const now = this.records.byUuid("patient", patient.uuid) ?? patient;
      const weight = vitals.weight === "" ? null : Number(vitals.weight) * (vitals.weight_unit === "lb" ? 0.45359237 : 1);
      const height = vitals.height === "" ? null : Number(vitals.height) * (vitals.height_unit === "in" ? 2.54 : 1);
      if (weight !== null || height !== null) {
        // The server does the same when it gets the vital signs.
        const data = { ...now.data, ...(weight === null ? {} : { weight: short(weight, 2) }), ...(height === null ? {} : { height: short(height, 1) }) };
        this.records.save("patient", data, now.uuid, false);
      }
      return { id: idOf(vital), prescription_id: null, recorded_at: this.desk.engine.clock.plain(vital.data.recorded_at), vitals };
    });
  }

  private checkedVitals(body: Json): Json {
    const isCelsius = body.temperature_unit === "c";
    const isInches = body.height_unit === "in";
    const limits: Record<string, [number, number]> = {
      pulse: [20, 350],
      temperature: isCelsius ? [25, 45] : [77, 113],
      spo2: [30, 100],
      rr: [4, 120],
      weight: [0.2, 700],
      height: isInches ? [12, 107] : [30, 272],
      rbs: [0.5, 70],
    };
    const bp = text(body.bp);
    if (bp !== "" && !/^\d{2,3}\/\d{2,3}$/.test(bp)) throw this.desk.refusal("vitals_bp", "bp");
    const found: Json = { bp };
    for (const [field, [low, high]] of Object.entries(limits)) {
      const typed = text(body[field]);
      const value = Number(typed);
      const isWhole = ["pulse", "spo2", "rr"].includes(field);
      if (typed !== "" && (Number.isNaN(value) || value < low || value > high || (isWhole && !Number.isInteger(value)))) {
        throw this.desk.refusal("vital_range", field, { name: this.desk.refusal(field).message, low, high });
      }
      found[field] = typed;
    }
    if (Object.values(found).every((value) => value === "")) throw this.desk.refusal("vitals_empty", "vitals");
    return { ...found, temperature_unit: isCelsius ? "c" : "f", weight_unit: body.weight_unit === "lb" ? "lb" : "kg", height_unit: isInches ? "in" : "cm" };
  }
}
