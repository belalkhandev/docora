"use client";

import { useState, useTransition } from "react";
import { Building2, Clock, MapPin, Pencil, Phone, Plus, Trash2 } from "lucide-react";
import { deleteChamber, setChamberActive } from "@/actions/doctors";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { toastAction } from "@/lib/toast";
import { Switch } from "@/components/ui/switch";
import { summarizeSchedule } from "@/lib/doctors/helpers";
import { cn, formatCurrency } from "@/lib/utils";
import { DEFAULT_BOOKING, WEEKDAYS, type Chamber, type ChamberInput } from "@/types/doctor";
import type { HospitalOption } from "@/types/hospital";
import { routes } from "@/config/site";
import { ChamberForm } from "./chamber-form";

interface ChambersManagerProps {
  chambers: Chamber[];
  currency: string;
  hospitals: HospitalOption[];
  basePath?: string;
  headerTitle?: string;
}

const NEW_CHAMBER = "new";

const emptyChamber: ChamberInput = {
  name: "",
  hospitalSlug: null,
  booking: { ...DEFAULT_BOOKING },
  address: "",
  area: "",
  city: "Dhaka",
  phone: "",
  fee: 0,
  slotMinutes: 15,
  isActive: true,
  schedule: WEEKDAYS.map((day) => ({
    day,
    isOpen: day !== "friday",
    opensAt: "17:00",
    closesAt: "21:00",
    sessions: [{ opensAt: "17:00", closesAt: "21:00", limit: 20 }],
  })),
};

function toInput(chamber: Chamber): ChamberInput {
  return {
    name: chamber.name,
    hospitalSlug: chamber.hospitalSlug,
    booking: chamber.booking,
    address: chamber.address,
    area: chamber.area,
    city: chamber.city,
    phone: chamber.phone,
    fee: chamber.fee,
    slotMinutes: chamber.slotMinutes,
    schedule: chamber.schedule,
    isActive: chamber.isActive,
  };
}

export function ChambersManager({ chambers, currency, hospitals, basePath = routes.dashboardChambers, headerTitle }: ChambersManagerProps) {
  const [editing, setEditing] = useState<number | typeof NEW_CHAMBER | null>(null);
  const [isPending, startTransition] = useTransition();
  const close = () => setEditing(null);

  function handleDelete(chamber: Chamber) {
    if (!window.confirm(`Remove ${chamber.name}? Patients will no longer be able to book here.`)) {
      return;
    }
    startTransition(async () => {
      await toastAction(deleteChamber(chamber.id, basePath), "Removing chamber…");
    });
  }

  function toggle(chamber: Chamber, active: boolean) {
    startTransition(async () => {
      await toastAction(setChamberActive(chamber.id, active, basePath), active ? "Switching on…" : "Switching off…");
    });
  }

  const addButton = (
    <Button size={headerTitle ? "sm" : "md"} disabled={editing !== null} onClick={() => setEditing(NEW_CHAMBER)}>
      <Plus className="h-4 w-4" />
      Add chamber
    </Button>
  );
  const columns = "lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1.6fr)_auto]";
  const label = "text-xs font-semibold uppercase tracking-wider text-slate-500";

  return (
    <div className="space-y-4">
      {headerTitle ? <PageHeader title={headerTitle} actions={addButton} /> : null}

      <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
        {chambers.length > 0 ? (
          <div className={cn("hidden gap-6 border-b border-slate-100 bg-slate-50/60 px-5 py-3 lg:grid", columns)}>
            <span className={label}>Chamber</span>
            <span className={label}>Fee</span>
            <span className={label}>Online booking</span>
            <span className={label}>Visiting hours</span>
            <span className={cn(label, "w-[17rem] text-right")}>Actions</span>
          </div>
        ) : null}

        {editing === NEW_CHAMBER ? (
          <div className="border-b border-slate-100 p-5 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">New chamber</h2>
            <p className="mb-5 mt-0.5 text-sm text-slate-500">Add a location where you see patients.</p>
            <ChamberForm
              basePath={basePath}
              id={null}
              initialValues={emptyChamber}
              currency={currency}
              hospitals={hospitals}
              onDone={close}
            />
          </div>
        ) : null}

        {chambers.length === 0 && editing === null ? (
          <div className="flex flex-col items-center px-6 py-14 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
              <Building2 className="h-6 w-6" />
            </span>
            <p className="mt-4 text-base font-semibold text-slate-900">No chambers yet</p>
            <p className="mt-1 max-w-sm text-sm text-slate-500">
              Add the place where you see patients. Its area, fee and visiting hours appear on your
              public profile and open up online booking.
            </p>
            {headerTitle ? null : <div className="mt-5">{addButton}</div>}
          </div>
        ) : null}

        <ul className="divide-y divide-slate-100">
          {chambers.map((chamber) =>
            editing === chamber.id ? (
              <li key={chamber.id} className="p-5 sm:p-6">
                <h2 className="mb-5 text-base font-semibold text-slate-900">Edit {chamber.name}</h2>
                <ChamberForm
                  basePath={basePath}
                  hospitals={hospitals}
                  id={chamber.id}
                  initialValues={toInput(chamber)}
                  currency={currency}
                  onDone={close}
                />
              </li>
            ) : (
              <li
                key={chamber.id}
                className={cn("grid gap-x-6 gap-y-4 px-5 py-4 lg:items-center", columns, !chamber.isActive && "bg-slate-50")}
              >
                <div className="min-w-0">
                  <div className="flex flex-wrap items-center gap-2">
                    <h2 className={cn("text-sm font-semibold", chamber.isActive ? "text-slate-900" : "text-slate-500")}>{chamber.name}</h2>
                    {chamber.isActive ? null : (
                      <span className="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Switched off</span>
                    )}
                  </div>
                  <p className="mt-1 flex items-start gap-2 text-sm text-slate-600">
                    <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    {chamber.address}, {chamber.area}, {chamber.city}
                  </p>
                  <p className="mt-0.5 flex items-center gap-2 text-sm text-slate-600">
                    <Phone className="h-4 w-4 shrink-0 text-slate-400" />
                    {chamber.phone}
                  </p>
                </div>
                <div>
                  <p className={cn(label, "lg:hidden")}>Fee</p>
                  <p className="text-sm font-semibold text-slate-900">{formatCurrency(chamber.fee, currency)}</p>
                  <p className="text-xs text-slate-500">{chamber.slotMinutes} min per patient</p>
                </div>
                <div>
                  <p className={cn(label, "lg:hidden")}>Online booking</p>
                  <p className="text-sm font-semibold text-slate-900">
                    {chamber.booking.autoConfirm ? "Auto-confirm" : "Manual approval"}
                  </p>
                  <p className="text-xs text-slate-500">
                    {chamber.booking.dailyLimit > 0 ? `${chamber.booking.dailyLimit} per day` : "No daily limit"} ·{" "}
                    {chamber.booking.advanceDays} days ahead
                  </p>
                </div>
                <div>
                  <p className={cn(label, "lg:hidden")}>Visiting hours</p>
                  {summarizeSchedule(chamber.schedule).map((group) => (
                    <p key={group.days} className="flex items-center gap-1.5 text-sm text-slate-700">
                      <Clock className="h-3.5 w-3.5 shrink-0 text-slate-400" />
                      <span className="font-medium">{group.days}</span> {group.hours}
                    </p>
                  ))}
                </div>
                <div className="flex items-center gap-3 lg:w-[17rem] lg:justify-end">
                  <span className="flex items-center gap-2 text-sm text-slate-600">
                    <Switch
                      checked={chamber.isActive}
                      label={`${chamber.isActive ? "Switch off" : "Switch on"} ${chamber.name}`}
                      disabled={isPending || editing !== null}
                      onChange={(active) => toggle(chamber, active)}
                    />
                    {chamber.isActive ? "Open" : "Off"}
                  </span>
                  <Button variant="secondary" size="sm" disabled={editing !== null} onClick={() => setEditing(chamber.id)}>
                    <Pencil className="h-3.5 w-3.5" />
                    Edit
                  </Button>
                  <Button
                    variant="danger"
                    size="icon"
                    disabled={isPending || editing !== null}
                    onClick={() => handleDelete(chamber)}
                    aria-label={`Remove ${chamber.name}`}
                  >
                    <Trash2 className="h-4 w-4" />
                  </Button>
                </div>
              </li>
            ),
          )}
        </ul>

        {headerTitle || chambers.length === 0 || editing === NEW_CHAMBER ? null : (
          <div className="border-t border-slate-100 p-4">{addButton}</div>
        )}
      </div>
    </div>
  );
}
