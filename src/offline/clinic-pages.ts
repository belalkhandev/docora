import type { BillsDesk } from "./bills.ts";
import { idIn, int, type Json, type Rec } from "./data.ts";
import type { Desk } from "./desk.ts";
import { filtersOf, queueProps, type Page } from "./pages.ts";
import type { VisitsDesk } from "./visits.ts";

/** The clinic's pages from what is in this browser, with the props the server would give. */
export class ClinicPages {
  private readonly desk: Desk;
  private readonly visits: VisitsDesk;
  private readonly bills: BillsDesk;

  constructor(desk: Desk, visits: VisitsDesk, bills: BillsDesk) {
    this.desk = desk;
    this.visits = visits;
    this.bills = bills;
  }

  /** Where the panel starts without internet. */
  get start(): string | null {
    if (this.desk.can("appointments.view")) return "/org/appointments";
    return this.desk.can("bills.manage") ? "/org/bills" : null;
  }

  /** Null when this page is not kept here. */
  show(path: string, query: Json): Page | null {
    const area = path.replace(/^\/org\/?/, "");
    const { records } = this.desk;
    if (area === "appointments" && this.desk.can("appointments.view")) return this.appointments(query);
    if (area === "appointments/queue" && this.desk.can("appointments.status")) return this.page("Appointments/Queue", { ...queueProps(this.desk, this.visits, query), screenUrl: this.desk.db.meta("screen_url") ?? undefined });
    const visit = records.find("appointment", idIn(area, "appointments/*/edit"));
    if (visit && this.desk.can("appointments.book")) return this.appointmentForm(visit);
    if (area === "day-closing") return { component: "Org/Offline", props: { reason: "Day closing needs the internet, because other computers may have taken money too." } };
    if (!area.startsWith("bills") || !this.desk.can("bills.manage")) return null;
    if (area === "bills") return this.billList(query);
    if (area === "bills/new") return this.newBill(query);
    const bill = records.find("patient_bill", idIn(area, "bills/*") ?? idIn(area, "bills/*/receipt"));
    if (!bill) return null;
    if (area.endsWith("/receipt")) return this.page("Bills/Receipt", { bill: this.bills.show(bill), letterhead: this.desk.profile.organization.letterhead, narrow: query.paper !== "a5" });
    return this.page("Bills/Show", { bill: this.bills.show(bill), methods: this.bills.methods, canAdjust: this.desk.can("bills.adjust") });
  }

  private page(component: string, props: Json): Page {
    return { component: `Org/${component}`, props };
  }

  private appointments(query: Json): Page {
    const filters = { ...filtersOf(query, { view: "today", search: null, doctor_id: null, chamber_id: null, status: null, visit_type: null, from: null, to: null, page: 1 }), per_page: 15 };
    const { data, meta } = this.visits.list(filters);
    return this.page("Appointments/Index", {
      appointments: data,
      pagination: meta,
      stats: this.visits.stats(),
      filters,
      doctors: this.doctors(),
      bills: this.desk.can("bills.manage") ? this.bills.forVisits(data.map((row) => row.id)) : null,
      canBook: this.desk.can("appointments.book"),
      canChangeStatus: this.desk.can("appointments.status"),
    });
  }

  private doctors(): Json[] {
    const doctors = new Map<number, Json>();
    for (const chamber of this.desk.chambers) {
      const doctor = doctors.get(chamber.doctor_id) ?? { id: chamber.doctor_id, name: chamber.doctor_name, chambers: [] };
      doctor.chambers.push(chamber);
      doctors.set(chamber.doctor_id, doctor);
    }
    return [...doctors.values()];
  }

  private appointmentForm(visit: Rec): Page {
    const appointment = this.visits.show(visit);
    return this.page("Appointments/Edit", { appointment, chambers: this.desk.chambers.filter((chamber) => chamber.doctor_id === appointment.doctor_id) });
  }

  private billList(query: Json): Page {
    const filters = filtersOf(query, { search: null, state: null, from: null, to: null });
    const { data, meta } = this.bills.list({ ...filters, page: query.page });
    return this.page("Bills/Index", { bills: data, pagination: meta, filters });
  }

  private newBill(query: Json): Page | null {
    const visit = this.desk.records.find("appointment", int(query.appointment));
    if (query.appointment && !visit) return null;
    return this.page("Bills/New", {
      appointment: visit && this.bills.prefill(visit),
      doctors: this.desk.profile.doctors,
      labTests: this.desk.profile.lab_tests,
      methods: this.bills.methods.filter((method) => method.value === "cash"),
      canDiscount: this.desk.can("bills.adjust"),
    });
  }
}
