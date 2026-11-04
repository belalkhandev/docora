import { first, type RawSearchParams } from "@/lib/doctors/search-params";
import {
  APPOINTMENT_STATUSES,
  APPOINTMENT_VIEWS,
  type AppointmentFilters,
  type AppointmentStatus,
  type AppointmentView,
} from "@/types/appointment";

export interface AppointmentQuery extends AppointmentFilters {
  view: AppointmentView;
}

export function parseAppointmentQuery(raw: RawSearchParams): AppointmentQuery {
  const view = first(raw.view) as AppointmentView | undefined;
  const status = first(raw.status) as AppointmentStatus | undefined;
  const chamberId = Number(first(raw.chamber));

  return {
    view: view && APPOINTMENT_VIEWS.includes(view) ? view : "today",
    search: first(raw.q)?.trim() || undefined,
    chamberId: Number.isInteger(chamberId) && chamberId > 0 ? chamberId : undefined,
    status: status && APPOINTMENT_STATUSES.includes(status) ? status : undefined,
  };
}

export function buildAppointmentQuery(query: Partial<AppointmentQuery>) {
  const params = new URLSearchParams();
  if (query.view) params.set("view", query.view);
  if (query.search) params.set("q", query.search);
  if (query.chamberId) params.set("chamber", String(query.chamberId));
  if (query.status) params.set("status", query.status);
  const value = params.toString();

  return value ? `?${value}` : "";
}
