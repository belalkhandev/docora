import { useState, useTransition } from "react";
import { Link } from "@inertiajs/react";
import {
  AlertTriangle,
  CalendarCheck,
  CalendarClock,
  Check,
  CalendarPlus,
  CalendarX,
  FileText,
  Inbox,
  Star,
  TrendingDown,
  TrendingUp,
  UserPlus,
  Users,
  X,
  type LucideIcon,
} from "lucide-react";
import { updateAppointmentStatus } from "@/actions/appointments";
import { AppointmentActions } from "@/components/dashboard/appointment-actions";
import { AppointmentStatusBadge } from "@/components/dashboard/appointment-status-badge";
import { buttonStyles } from "@/components/ui/button";
import { Card, CardHeader } from "@/components/ui/card";
import { Select } from "@/components/ui/select";
import { routes } from "@/config/site";
import { formatAge } from "@/lib/patient";
import { toastAction } from "@/lib/toast";
import { capitalize, cn, formatDay, formatTime, parseISODate, toISODate } from "@/lib/utils";
import type { Appointment, AppointmentStatus } from "@/types/appointment";
import { visitTypeLabel } from "@/types/appointment";

export interface OverviewAlert {
  kind: string;
  tone: "warning" | "danger";
  message: string;
  href: string;
  action: string;
}

export interface Metric {
  value: number;
  delta: number | null;
}

type GenderCounts = Record<"male" | "female" | "other", number>;

export interface Demographics {
  total: number;
  gender: GenderCounts;
  ages: ({ label: string } & GenderCounts)[];
}

export interface OverviewData {
  access: { appointments: boolean; prescriptions: boolean };
  metrics: {
    today: Metric;
    booked: Metric;
    cancelled: Metric;
    newBookings: Metric;
    upcoming: Metric;
    patients: Metric | null;
    prescriptions: Metric | null;
    rating: number;
    reviews: number;
  };
  alerts: OverviewAlert[];
  trend: { date: string; total: number }[];
  demographics: Demographics;
  schedule: unknown[];
  requests: unknown[];
}

interface StatCardProps {
  label: string;
  value: string | number;
  icon: LucideIcon;
  tone: string;
  delta?: number | null;
  compare?: string;
  inverse?: boolean;
}

export function buildStatCards(overview: OverviewData): StatCardProps[] {
  const { metrics, access } = overview;
  const cards: StatCardProps[] = [
    { label: "Appointments today", value: metrics.today.value, icon: CalendarClock, tone: "bg-brand-50 text-brand-700", delta: metrics.today.delta, compare: "vs yesterday" },
    { label: "Booked this month", value: metrics.booked.value, icon: CalendarCheck, tone: "bg-emerald-50 text-emerald-700", delta: metrics.booked.delta, compare: "vs last month" },
    { label: "New bookings", value: metrics.newBookings.value, icon: UserPlus, tone: "bg-orange-50 text-orange-600", delta: metrics.newBookings.delta, compare: "vs previous 7 days" },
    { label: "Cancelled this month", value: metrics.cancelled.value, icon: CalendarX, tone: "bg-rose-50 text-rose-600", delta: metrics.cancelled.delta, compare: "vs last month", inverse: true },
  ];

  if (access.prescriptions && metrics.patients && metrics.prescriptions) {
    cards.push(
      { label: "Total patients", value: metrics.patients.value, icon: Users, tone: "bg-violet-50 text-violet-700", delta: metrics.patients.delta, compare: "vs last month" },
      { label: "Prescriptions this month", value: metrics.prescriptions.value, icon: FileText, tone: "bg-sky-50 text-sky-700", delta: metrics.prescriptions.delta, compare: "vs last month" },
    );
  } else {
    cards.push(
      { label: "Upcoming", value: metrics.upcoming.value, icon: CalendarPlus, tone: "bg-violet-50 text-violet-700" },
      { label: "Rating", value: metrics.reviews > 0 ? metrics.rating.toFixed(1) : "—", icon: Star, tone: "bg-amber-50 text-amber-600", compare: `${metrics.reviews} reviews` },
    );
  }

  return cards;
}

export function StatCards({ cards }: { cards: StatCardProps[] }) {
  return (
    <div className="grid grid-cols-2 gap-3 sm:gap-4">
      {cards.map(({ label, value, icon: Icon, tone, delta, compare, inverse }) => {
        const up = (delta ?? 0) >= 0;
        const good = inverse ? !up : up;

        return (
          <Card key={label} className="flex flex-col gap-3 p-4">
            <div className="flex items-center gap-3">
              <span className={cn("flex h-10 w-10 shrink-0 items-center justify-center rounded-xl", tone)}>
                <Icon className="h-5 w-5" />
              </span>
              <p className="min-w-0 text-sm font-medium leading-tight text-slate-500">{label}</p>
            </div>
            <div className="flex flex-wrap items-end justify-between gap-x-3 gap-y-1">
              <p className="font-display text-3xl font-bold leading-none text-slate-900">{value}</p>
              <p className="flex items-center gap-1 text-[11px] text-slate-400">
                {delta !== null && delta !== undefined ? (
                  <span className={cn("inline-flex items-center gap-0.5 rounded px-1 py-0.5 font-semibold", good ? "bg-emerald-50 text-emerald-700" : "bg-rose-50 text-rose-600")}>
                    {up ? <TrendingUp className="h-3 w-3" /> : <TrendingDown className="h-3 w-3" />}
                    {up ? "+" : ""}
                    {delta}%
                  </span>
                ) : null}
                {compare}
              </p>
            </div>
          </Card>
        );
      })}
    </div>
  );
}

const PERIODS = [
  { value: "7", label: "Last 7 days" },
  { value: "14", label: "Last 14 days" },
  { value: "30", label: "Last 30 days" },
];

export function BookingsChart({ trend }: { trend: OverviewData["trend"] }) {
  const [period, setPeriod] = useState("14");
  const days = trend.slice(-Number(period));
  const peak = Math.max(1, ...days.map((day) => day.total));
  const top = Math.max(...days.map((day) => day.total));
  const topIndex = top > 0 ? days.findIndex((day) => day.total === top) : -1;
  const labelEvery = days.length > 14 ? 3 : days.length > 7 ? 2 : 1;
  const ticks = [peak, Math.round(peak / 2), 0];

  return (
    <Card className="h-full">
      <CardHeader
        title="Appointments overview"
        description="Bookings per day."
        action={
          <Select aria-label="Chart period" value={period} onChange={(event) => setPeriod(event.target.value)} className="h-8 w-36 text-xs">
            {PERIODS.map((item) => (
              <option key={item.value} value={item.value}>
                {item.label}
              </option>
            ))}
          </Select>
        }
      />
      <div className="flex gap-3 px-5 pb-5 pt-8 sm:px-6">
        <div className="flex h-56 flex-col justify-between pb-6 text-right text-xs text-slate-400">
          {ticks.map((tick, index) => (
            <span key={index}>{tick}</span>
          ))}
        </div>
        <div className="min-w-0 flex-1">
          <div className="flex h-56 items-end gap-1.5 border-b border-slate-100 sm:gap-2" role="img" aria-label="Appointments booked per day">
            {days.map((day, index) => (
              <div key={day.date} className="group flex h-full min-w-0 flex-1 flex-col items-center justify-end" title={`${formatDay(day.date, { day: "numeric", month: "short" })}: ${day.total}`}>
                <span
                  className={cn(
                    "mb-1.5 rounded-full border px-1.5 text-[11px] font-medium leading-5",
                    index === topIndex ? "border-brand-600 bg-brand-50 text-brand-700" : "border-slate-300 bg-white text-slate-500",
                    index !== topIndex && "hidden group-hover:block",
                    index !== topIndex && days.length <= 7 && "block",
                  )}
                >
                  {day.total}
                </span>
                <div
                  className={cn("w-full rounded-t-md transition-colors", index === topIndex ? "bg-brand-600" : "bg-brand-100 group-hover:bg-brand-200")}
                  style={{ height: `${(day.total / peak) * 82}%`, minHeight: 6 }}
                />
              </div>
            ))}
          </div>
          <div className="mt-2 flex gap-1.5 text-[11px] text-slate-400 sm:gap-2">
            {days.map((day, index) => (
              <span key={day.date} className="min-w-0 flex-1 truncate text-center">
                {index % labelEvery === 0 ? formatDay(day.date, { day: "numeric", month: "short" }) : ""}
              </span>
            ))}
          </div>
        </div>
      </div>
    </Card>
  );
}

const GENDERS = [
  { key: "male", label: "Male", color: "var(--chart-male, #0080f6)" },
  { key: "female", label: "Female", color: "var(--chart-female, #ec4899)" },
  { key: "other", label: "Other", color: "var(--chart-other, #94a3b8)" },
] as const;

export function GenderChart({ demographics }: { demographics: Demographics }) {
  const { total, gender } = demographics;
  let cursor = 0;
  const stops = GENDERS.filter((item) => gender[item.key] > 0).map((item) => {
    const start = cursor;
    cursor += (gender[item.key] / total) * 100;
    return `${item.color} ${start}% ${cursor}%`;
  });

  return (
    <Card className="h-full">
      <CardHeader title="Patients by gender" description={`${total} ${total === 1 ? "patient" : "patients"} in total.`} />
      {total === 0 ? (
        <p className="px-5 py-10 text-center text-sm text-slate-500 sm:px-6">No patients yet.</p>
      ) : (
        <div className="flex flex-wrap items-center gap-6 px-5 py-6 sm:px-6">
          <div
            className="relative h-36 w-36 shrink-0 rounded-full"
            style={{ background: `conic-gradient(${stops.join(", ")})` }}
            role="img"
            aria-label="Patients by gender"
          >
            <div className="absolute inset-4 flex flex-col items-center justify-center rounded-full bg-white">
              <span className="font-display text-2xl font-bold text-slate-900">{total}</span>
              <span className="text-[11px] text-slate-400">patients</span>
            </div>
          </div>
          <ul className="min-w-0 flex-1 space-y-3">
            {GENDERS.map((item) => (
              <li key={item.key} className="flex items-center justify-between gap-3 text-sm">
                <span className="flex items-center gap-2 text-slate-600">
                  <span className="h-2.5 w-2.5 rounded-full" style={{ background: item.color }} />
                  {item.label}
                </span>
                <span className="font-semibold text-slate-900">
                  {gender[item.key]} <span className="text-xs font-normal text-slate-400">({Math.round((gender[item.key] / total) * 100)}%)</span>
                </span>
              </li>
            ))}
          </ul>
        </div>
      )}
    </Card>
  );
}

export function AgeChart({ demographics }: { demographics: Demographics }) {
  const totals = demographics.ages.map((band) => band.male + band.female + band.other);
  const peak = Math.max(1, ...totals);
  const known = totals.reduce((sum, value) => sum + value, 0);

  return (
    <Card className="h-full">
      <CardHeader title="Patients by age range" description={known === 0 ? "No age recorded yet." : `${known} with a recorded age.`} />
      <div className="px-5 py-5 sm:px-6">
        <div className="flex h-44 items-end gap-3" role="img" aria-label="Patients by age range">
          {demographics.ages.map((band, index) => (
            <div key={band.label} className="flex h-full min-w-0 flex-1 flex-col items-center justify-end" title={`${band.label}: ${band.male} male, ${band.female} female, ${band.other} other`}>
              <span className="mb-1 text-xs font-semibold text-slate-700">{totals[index]}</span>
              <div className="flex w-full flex-col-reverse overflow-hidden rounded-t-md" style={{ height: `${(totals[index] / peak) * 80}%`, minHeight: totals[index] > 0 ? 6 : 2 }}>
                {GENDERS.map((item) => (band[item.key] > 0 ? <div key={item.key} style={{ background: item.color, height: `${(band[item.key] / totals[index]) * 100}%` }} /> : null))}
              </div>
            </div>
          ))}
        </div>
        <div className="mt-2 flex gap-3 text-[11px] text-slate-500">
          {demographics.ages.map((band) => (
            <span key={band.label} className="min-w-0 flex-1 truncate text-center">
              {band.label}
            </span>
          ))}
        </div>
        <ul className="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-500">
          {GENDERS.map((item) => (
            <li key={item.key} className="flex items-center gap-1.5">
              <span className="h-2 w-2 rounded-full" style={{ background: item.color }} />
              {item.label}
            </li>
          ))}
        </ul>
      </div>
    </Card>
  );
}

const DOT: Partial<Record<AppointmentStatus, string>> = {
  pending: "bg-amber-400",
  confirmed: "bg-brand-600",
  completed: "bg-emerald-500",
};

export function UpcomingSchedule({ appointments, canPrescribe }: { appointments: Appointment[]; canPrescribe: boolean }) {
  const todayIso = toISODate(new Date());
  const [selected, setSelected] = useState(todayIso);
  const dates = Array.from({ length: 14 }, (_, index) => {
    const date = parseISODate(todayIso);
    date.setDate(date.getDate() + index);
    return toISODate(date);
  });
  const forDay = (date: string) => appointments.filter((appointment) => appointment.date === date);
  const rows = forDay(selected);

  return (
    <Card>
      <div className="px-5 pt-5 sm:px-6">
        <div className="flex items-center justify-between gap-3">
          <h2 className="text-base font-semibold text-slate-900">Upcoming appointments</h2>
          <span className="text-sm font-medium text-slate-500">{formatDay(selected, { month: "long", year: "numeric" })}</span>
        </div>
        <div className="-mx-1 mt-4 flex gap-2 overflow-x-auto px-1 pb-3" role="tablist" aria-label="Choose a day">
          {dates.map((date) => {
            const statuses = [...new Set(forDay(date).map((appointment) => appointment.status))];
            const active = date === selected;

            return (
              <button
                key={date}
                type="button"
                role="tab"
                aria-selected={active}
                onClick={() => setSelected(date)}
                className={cn(
                  "flex w-14 shrink-0 flex-col items-center rounded-xl border py-2 transition",
                  active ? "border-brand-600 bg-brand-50 text-brand-700" : "border-slate-200 bg-white text-slate-700 hover:border-slate-300",
                )}
              >
                <span className="text-[11px] font-medium uppercase text-slate-400">{formatDay(date, { weekday: "short" })}</span>
                <span className="text-lg font-semibold leading-6">{formatDay(date, { day: "numeric" })}</span>
                <span className="mt-1 flex h-1.5 gap-0.5">
                  {statuses.map((status) => (
                    <span key={status} className={cn("h-1.5 w-1.5 rounded-full", DOT[status] ?? "bg-slate-300")} />
                  ))}
                </span>
              </button>
            );
          })}
        </div>
      </div>

      {rows.length === 0 ? (
        <div className="flex flex-col items-center border-t border-slate-100 px-6 py-12 text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
            <CalendarX className="h-6 w-6" />
          </span>
          <p className="mt-4 text-sm text-slate-600">No appointments on this day.</p>
        </div>
      ) : (
        <ul className="divide-y divide-slate-100 border-t border-slate-100">
          {rows.map((appointment) => (
            <li key={appointment.id} className="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5 sm:px-6">
              <span className="flex h-10 min-w-10 items-center justify-center rounded-lg bg-brand-50 px-2 text-sm font-bold text-brand-700">{appointment.serialLabel ?? "–"}</span>
              <div className="min-w-0 flex-1 basis-44">
                <p className="truncate text-sm font-semibold text-slate-900">{appointment.patientName}</p>
                <p className="truncate text-xs text-slate-500">
                  {formatAge({ years: appointment.patientAge, months: appointment.patientAgeMonths, days: appointment.patientAgeDays })} · {capitalize(appointment.patientGender)}
                  {appointment.reason ? ` · ${appointment.reason}` : ""}
                </p>
              </div>
              <div className="basis-36 text-xs">
                <p className="font-medium text-slate-900">{appointment.expectedTime ? `~ ${formatTime(appointment.expectedTime)}` : appointment.serial ? visitTypeLabel[appointment.visitType] : "Awaiting serial"}</p>
                <p className="truncate text-slate-500">{appointment.chamberName}</p>
              </div>
              <AppointmentStatusBadge status={appointment.status} />
              <AppointmentActions id={appointment.id} status={appointment.status} patientName={appointment.patientName} canPrescribe={canPrescribe} />
            </li>
          ))}
        </ul>
      )}
    </Card>
  );
}

const relative = new Intl.RelativeTimeFormat("en", { numeric: "auto" });

function requestedAgo(createdAt: string) {
  const minutes = Math.round((new Date(createdAt).getTime() - Date.now()) / 60000);
  if (!Number.isFinite(minutes)) return "";
  if (Math.abs(minutes) < 60) return relative.format(minutes, "minute");
  if (Math.abs(minutes) < 1440) return relative.format(Math.round(minutes / 60), "hour");
  return relative.format(Math.round(minutes / 1440), "day");
}

export function AppointmentRequests({ requests }: { requests: Appointment[] }) {
  const [busy, startTransition] = useTransition();

  const respond = (id: number, status: AppointmentStatus) =>
    startTransition(async () => {
      await toastAction(updateAppointmentStatus(id, status), "Updating appointment…");
    });

  return (
    <Card className="overflow-hidden">
      <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div className="flex items-center gap-2.5">
          <h2 className="text-base font-semibold text-slate-900">Appointment requests</h2>
          {requests.length > 0 ? (
            <span className="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">{requests.length}</span>
          ) : null}
        </div>
        <Link href={`${routes.dashboardAppointments}?view=all&status=pending`} className="shrink-0 text-sm font-medium text-brand-700 hover:underline">
          All appointments
        </Link>
      </div>
      {requests.length === 0 ? (
        <div className="flex flex-col items-center px-6 py-12 text-center">
          <span className="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
            <Inbox className="h-5 w-5" />
          </span>
          <p className="mt-3 text-sm font-medium text-slate-700">All caught up</p>
          <p className="mt-0.5 text-xs text-slate-500">No requests are waiting for you.</p>
        </div>
      ) : (
        <ul className="divide-y divide-slate-100">
          {requests.map((request) => (
            <li key={request.id} className="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-slate-50/70">
              <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700">
                {request.patientName.charAt(0).toUpperCase()}
              </span>
              <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-semibold text-slate-900">{request.patientName}</p>
                <p className="truncate text-xs text-slate-500">
                  {formatDay(request.date, { weekday: "short", day: "numeric", month: "short" })} · {request.chamberName}
                </p>
                <p className="truncate text-[11px] text-slate-400">{request.reason || requestedAgo(request.createdAt)}</p>
              </div>
              <div className="flex shrink-0 gap-1.5">
                <button
                  type="button"
                  disabled={busy}
                  aria-label={`Accept the request from ${request.patientName}`}
                  title="Accept"
                  onClick={() => respond(request.id, "confirmed")}
                  className="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 transition hover:bg-emerald-100 disabled:opacity-50"
                >
                  <Check className="h-4 w-4" />
                </button>
                <button
                  type="button"
                  disabled={busy}
                  aria-label={`Reject the request from ${request.patientName}`}
                  title="Reject"
                  onClick={() => {
                    if (window.confirm(`Reject the request from ${request.patientName}?`)) respond(request.id, "cancelled");
                  }}
                  className="flex h-8 w-8 items-center justify-center rounded-full bg-rose-50 text-rose-600 transition hover:bg-rose-100 disabled:opacity-50"
                >
                  <X className="h-4 w-4" />
                </button>
              </div>
            </li>
          ))}
        </ul>
      )}
    </Card>
  );
}

export function Alerts({ alerts }: { alerts: OverviewAlert[] }) {
  if (alerts.length === 0) return null;

  return (
    <div className="space-y-2">
      {alerts.map((alert) => (
        <div
          key={alert.kind + alert.message}
          className={cn(
            "flex flex-wrap items-center gap-3 rounded-lg border p-3.5 text-sm",
            alert.tone === "danger" ? "border-rose-200 bg-rose-50 text-rose-800" : "border-amber-200 bg-amber-50 text-amber-800",
          )}
        >
          <AlertTriangle className="h-4 w-4 shrink-0" />
          <p className="min-w-0 flex-1">{alert.message}</p>
          <Link href={alert.href} className={buttonStyles({ variant: "secondary", size: "sm" })}>
            {alert.action}
          </Link>
        </div>
      ))}
    </div>
  );
}
