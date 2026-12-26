import { addDays, idIn, int, text, type Json, type Rec } from "./data.ts";
import { idOf, type Desk } from "./desk.ts";
import type { PatientsDesk } from "./patients.ts";
import type { ListsDesk } from "./lists.ts";
import type { RxDesk } from "./prescriptions.ts";
import { time } from "./records.ts";
import type { VisitsDesk } from "./visits.ts";

export interface Page {
  component: string;
  props: Json;
}

const TREND_DAYS = 30;
const SCHEDULE_DAYS = 14;

/** The month before "2026-01" is "2025-12". */
const monthBefore = (month: string) => addDays(`${month}-01`, -1).slice(0, 7);

/** The filters of a list page, as the server reads them from the address. */
export function filtersOf(query: Json, blank: Json): Json {
  const found: Json = { ...blank };
  for (const key of Object.keys(blank)) {
    const value = text(query[key] ?? (key === "search" ? query.q : key === "chamber_id" ? query.chamber : key === "doctor_id" ? query.doctor : undefined));
    if (value !== "") found[key] = ["page", "chamber_id", "doctor_id"].includes(key) ? int(value, blank[key] ?? 1) : value;
  }
  return found;
}

/** What the live queue shows, for a doctor and for a clinic. */
export function queueProps(desk: Desk, visits: VisitsDesk, query: Json): Json {
  const urls = desk.db.meta<Json>("queue_urls") ?? {};
  const chamber = desk.chamber(query.chamber) ?? desk.chambers[0] ?? null;
  return {
    chambers: desk.chambers.map(({ id, name, doctor_name }) => ({ id, name: doctor_name ? `${doctor_name} · ${name}` : name, display_url: urls[id] ?? "" })),
    chamberId: chamber?.id ?? null,
    state: chamber && visits.queueState(chamber.id),
    today: chamber ? visits.roster(chamber.id) : [],
    date: desk.today,
  };
}

/** The website's pages from what is in this browser, with the props the server would give. */
export class Pages {
  private readonly desk: Desk;
  private readonly visits: VisitsDesk;
  private readonly patients: PatientsDesk;
  private readonly rx: RxDesk;
  private readonly lists: ListsDesk;

  constructor(desk: Desk, visits: VisitsDesk, patients: PatientsDesk, rx: RxDesk, lists: ListsDesk) {
    this.desk = desk;
    this.visits = visits;
    this.patients = patients;
    this.rx = rx;
    this.lists = lists;
  }

  /** Null when this page is not kept here. */
  show(path: string, query: Json): Page | null {
    const area = path.replace(/^\/dashboard\/?/, "");
    if (area === "appointments") return this.appointments(query);
    if (area === "appointments/new") return this.appointmentForm(null);
    if (area === "appointments/queue") return this.page("Appointments/Queue", queueProps(this.desk, this.visits, query));
    const edited = idIn(area, "appointments/*/edit");
    if (edited !== null) {
      const visit = this.desk.records.find("appointment", edited);
      return visit && this.appointmentForm(visit);
    }
    if (!this.desk.isDoctor) return null;
    if (area === "") return this.overview();
    if (area === "prescriptions") return this.prescriptions(query);
    if (area === "prescriptions/write") return this.writer();
    if (area === "prescriptions/templates") return this.templates();
    if (area === "prescriptions/templates/new") return this.page("Prescriptions/Write", { ...this.rx.context(), templates: this.lists.templates(), appointments: [], document: null, templateMode: true });
    if (area === "prescriptions/patients") return this.patientList(query);
    if (area === "prescriptions/layout") return this.page("Prescriptions/Layout", this.rx.context());
    if (area === "prescriptions/print-layout") return this.page("Prescriptions/PrintLayout", this.rx.context());
    if (area === "prescriptions/presets") return this.page("Prescriptions/Presets", this.rx.context());
    const patient = this.desk.records.find("patient", idIn(area, "prescriptions/patients/*"));
    return patient && this.page("Prescriptions/PatientShow", this.patient(patient));
  }

  private page(component: string, props: Json): Page {
    return { component: `Dashboard/${component}`, props };
  }

  private appointments(query: Json): Page {
    const filters = { ...filtersOf(query, { view: "today", search: null, chamber_id: null, status: null, visit_type: null, from: null, to: null, page: 1 }), per_page: 15 };
    const { data, meta } = this.visits.list(filters);
    return this.page("Appointments/Index", {
      appointments: data,
      pagination: meta,
      stats: this.desk.can("stats.view") ? this.visits.stats() : null,
      filters,
      chambers: this.desk.chambers,
      canPrescribe: this.desk.isDoctor,
      canRunQueue: this.desk.can("appointments.status"),
    });
  }

  private appointmentForm(visit: Rec | null): Page {
    return this.page("Appointments/Form", { appointment: visit && this.visits.show(visit), chambers: this.desk.chambers });
  }

  private prescriptions(query: Json): Page {
    const filters = { ...filtersOf(query, { search: null, chamber_id: null, status: null, submitted: null, from: null, to: null, page: 1 }), per_page: 15 };
    return this.page("Prescriptions/Index", { overview: this.rx.overview(), prescriptions: this.rx.list(filters), chambers: this.desk.chambers, filters });
  }

  /** The prescription being written, kept in the session on the server. */
  draft(): Rec | null {
    return this.desk.records.find("prescription", this.desk.db.meta<number>("draft"));
  }

  private writer(): Page {
    const draft = this.draft();
    const document = draft && this.rx.document(draft);
    const visits = this.visits.ofToday().filter((visit) => visit.data.status !== "cancelled" && (visit.uuid === draft?.data.appointment_uuid || !this.rx.isWritten(visit)));
    return this.page("Prescriptions/Write", { ...this.rx.context(), templates: this.lists.templates(), appointments: visits.map((visit) => this.visits.show(visit)), document });
  }

  private templates(): Page {
    const draft = this.draft();
    const patient = draft?.data.status === "draft" ? this.desk.records.byUuid("patient", draft.data.patient_uuid) : null;
    return this.page("Prescriptions/Templates", { ...this.rx.context(), templates: this.lists.templates(), writing: patient && { id: idOf(draft), patient: patient.data.name } });
  }

  private patientList(query: Json): Page {
    const filters = { ...filtersOf(query, { search: null, page: 1 }), per_page: 20, follow_up_due: false };
    return this.page("Prescriptions/Patients", { patients: this.patients.list(filters), filters });
  }

  /** Everything about one person, for their page and for the history beside a prescription. */
  patient(patient: Rec): Json {
    const [main, ...others] = this.patients.home(patient);
    const isMain = main.uuid === patient.uuid;
    const family = isMain ? others : [];
    const written = this.rx.ofPatients([patient, ...family]);
    const visits = new Set(written.map((rx) => text(rx.data.appointment_uuid)));
    return {
      patient: this.patients.show(patient),
      parent: isMain ? null : { id: idOf(main), name: main.data.name },
      prescriptions: this.rx.summaries(written),
      appointments: this.visits.ofPatient(patient.data.phone, isMain ? null : patient.data.name, visits),
      vitals: this.patients.vitals(patient),
      chambers: this.desk.chambers,
      family: family.map((member) => this.patients.row(member)),
      isMain,
    };
  }

  /** Numbers of the last weeks are counted here. Those about all years are as they were with the last internet. */
  private overview(): Page | null {
    const saved = this.desk.db.meta<Json>("overview");
    if (!saved) return null;
    const { today } = this.desk;
    const month = today.slice(0, 7);
    const last = monthBefore(month);
    const visits = this.visits.all().map(({ data }) => data);
    const count = (test: (visit: Json) => boolean) => visits.filter(test).length;
    const metric = (value: number, previous: number) => ({ value, delta: previous > 0 ? Math.round(((value - previous) / previous) * 1000) / 10 : null });
    const isOn = (visit: Json) => visit.status !== "cancelled";
    const bookedDaysAgo = (visit: Json) => (this.desk.engine.clock.time - time(visit.created_at)) / 86_400_000;
    const from = addDays(today, 1 - TREND_DAYS);
    const days = new Map(Array.from({ length: TREND_DAYS }, (_, index) => [addDays(from, index), 0]));
    for (const visit of visits) if (isOn(visit) && days.has(visit.date)) days.set(visit.date, (days.get(visit.date) ?? 0) + 1);

    const overview = {
      ...saved.overview,
      metrics: {
        ...saved.overview.metrics,
        today: metric(count((visit) => visit.date === today && isOn(visit)), count((visit) => visit.date === addDays(today, -1) && isOn(visit))),
        booked: metric(count((visit) => visit.date.startsWith(month) && isOn(visit)), count((visit) => visit.date.startsWith(last) && isOn(visit))),
        cancelled: metric(count((visit) => visit.date.startsWith(month) && !isOn(visit)), count((visit) => visit.date.startsWith(last) && !isOn(visit))),
        newBookings: metric(count((visit) => bookedDaysAgo(visit) <= 7), count((visit) => bookedDaysAgo(visit) > 7 && bookedDaysAgo(visit) <= 14)),
        upcoming: metric(count((visit) => visit.date > today && isOn(visit)), 0),
        ...(saved.overview.metrics.prescriptions ? { prescriptions: metric(this.rx.savedIn(month), this.rx.savedIn(last)) } : {}),
      },
      trend: [...days].map(([date, total]) => ({ date, total })),
      schedule: this.visits.sorted(today, addDays(today, SCHEDULE_DAYS - 1)).slice(0, 300).map((visit) => this.visits.show(visit)),
      requests: this.visits
        .sorted(today, "9999-12-31")
        .filter((visit) => visit.data.status === "pending")
        .slice(0, 5)
        .map((visit) => this.visits.show(visit)),
    };
    return this.page("Overview", { ...saved, overview });
  }
}
