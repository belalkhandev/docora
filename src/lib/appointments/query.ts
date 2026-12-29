import { first, type RawSearchParams } from "@/lib/doctors/search-params";
import { toISODate } from "@/lib/utils";
import {
  APPOINTMENT_STATUSES,
  APPOINTMENT_VIEWS,
  VISIT_TYPES,
  type AppointmentFilters,
  type AppointmentStatus,
  type AppointmentView,
  type VisitType,
} from "@/types/appointment";

export interface AppointmentQuery extends AppointmentFilters {
  view: AppointmentView;
  doctorId?: number;
}

const DATE = /^\d{4}-\d{2}-\d{2}$/;

function isoDate(value: string | undefined) {
  return value && DATE.test(value) ? value : undefined;
}

export function parseAppointmentQuery(raw: RawSearchParams): AppointmentQuery {
  const view = first(raw.view) as AppointmentView | undefined;
  const status = first(raw.status) as AppointmentStatus | undefined;
  const visitType = first(raw.visit_type) as VisitType | undefined;
  const chamberId = Number(first(raw.chamber));

  return {
    view: view && APPOINTMENT_VIEWS.includes(view) ? view : "today",
    search: first(raw.q)?.trim() || undefined,
    chamberId: Number.isInteger(chamberId) && chamberId > 0 ? chamberId : undefined,
    status: status && APPOINTMENT_STATUSES.includes(status) ? status : undefined,
    visitType: visitType && VISIT_TYPES.includes(visitType) ? visitType : undefined,
    from: isoDate(first(raw.from)),
    to: isoDate(first(raw.to)),
    page: Number.isInteger(Number(first(raw.page))) && Number(first(raw.page)) > 1 ? Number(first(raw.page)) : undefined,
  };
}

export function buildAppointmentQuery(query: Partial<AppointmentQuery>) {
  const params = new URLSearchParams();
  if (query.view) params.set("view", query.view);
  if (query.search) params.set("q", query.search);
  if (query.doctorId) params.set("doctor", String(query.doctorId));
  if (query.chamberId) params.set("chamber", String(query.chamberId));
  if (query.status) params.set("status", query.status);
  if (query.visitType) params.set("visit_type", query.visitType);
  if (query.from) params.set("from", query.from);
  if (query.to) params.set("to", query.to);
  if (query.page && query.page > 1) params.set("page", String(query.page));
  const value = params.toString();

  return value ? `?${value}` : "";
}

/** The list of the day an appointment is on, so the one just saved is in view. */
export function appointmentDayQuery(date: string) {
  return date === toISODate(new Date()) ? "" : buildAppointmentQuery({ view: "all", from: date, to: date });
}
