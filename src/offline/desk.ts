import { Refusal, int, type Json, type Rec } from "./data.ts";
import type { Records } from "./records.ts";
import type { SyncEngine } from "./sync.ts";
import { say, type Language } from "./words.ts";

/** What the staff of a clinic may do, by the names the doctors' part uses. */
const CLINIC_NAMES: Record<string, string> = { "appointments.book": "appointments.manage" };

/** What every part of the browser's own answers needs: the records, who is asking, and the words for a refusal. */
export class Desk {
  readonly engine: SyncEngine;
  language: Language = "en";
  site = "";

  constructor(engine: SyncEngine) {
    this.engine = engine;
  }

  get records(): Records {
    return this.engine.records;
  }

  get db() {
    return this.engine.db;
  }

  get today(): string {
    return this.engine.clock.today;
  }

  get profile(): Json {
    return this.engine.profile ?? {};
  }

  /** The front desk of a clinic, and not a doctor or an assistant. */
  get isClinic(): boolean {
    return this.engine.isClinic;
  }

  get home(): string {
    return this.engine.home;
  }

  get doctorId(): number {
    return this.profile.doctor.id;
  }

  get isDoctor(): boolean {
    return this.profile.user.role === "doctor";
  }

  can(permission: string): boolean {
    return this.profile.permissions.includes((this.isClinic && CLINIC_NAMES[permission]) || permission);
  }

  get chambers(): Json[] {
    return this.profile.chambers;
  }

  chamber(id: unknown): Json | null {
    return this.chambers.find((row) => row.id === int(id)) ?? null;
  }

  refusal(key: string, field: string | null = null, values: Record<string, string | number> = {}, status = 422): Refusal {
    const message = say(key, this.language, values);
    return new Refusal(status, message, field ? { [field]: [message] } : {});
  }

  needs(allowed: boolean) {
    if (!allowed) throw this.refusal(this.isClinic ? "no_access_clinic" : "no_access", null, {}, 403);
  }

  /** Two computers of a clinic without internet would give the same serial, so only one of them does. */
  needsSerials() {
    if (!this.isClinic || this.profile.takes_bookings) return;
    const name = this.profile.booking_device;
    throw name ? this.refusal("other_desk_books", null, { name }) : this.refusal("no_desk_books");
  }

  /** Runs a change, unless this browser has been without internet for too long. */
  change<T>(run: () => T): Promise<T> {
    if (this.engine.needsConnection) return Promise.reject(this.refusal("needs_connection", null, {}, 423));
    return this.db.change(run);
  }

  page<T>(rows: T[], query: Json, size: number): { data: T[]; meta: Json } {
    const perPage = Math.max(1, int(query.per_page, size));
    const current = Math.max(1, int(query.page, 1));
    const start = (current - 1) * perPage;
    const data = rows.slice(start, start + perPage);
    return {
      data,
      meta: {
        current_page: current,
        last_page: Math.max(1, Math.ceil(rows.length / perPage)),
        per_page: perPage,
        total: rows.length,
        from: data.length > 0 ? start + 1 : null,
        to: data.length > 0 ? start + data.length : null,
      },
    };
  }
}

/** The server's id once it has one, so a page works the same with and without internet. */
export const idOf = (record: Rec | null | undefined): number | null => (record ? (record.onlineId ?? record.id) : null);

export const pick = (data: Json, keys: readonly string[]): Json => Object.fromEntries(keys.map((key) => [key, data[key] ?? null]));
