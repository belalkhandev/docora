"use client";

import { useState, useTransition } from "react";
import { Building2, Clock, MapPin, Pencil, Phone, Plus, Trash2 } from "lucide-react";
import { deleteChamber, setChamberActive } from "@/actions/doctors";
import { Button } from "@/components/ui/button";
import { toastAction } from "@/lib/toast";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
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

export function ChambersManager({ chambers, currency, hospitals, basePath = routes.dashboardChambers }: ChambersManagerProps) {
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

  return (
    <div className="space-y-5">
      {chambers.length === 0 && editing === null ? (
        <Card className="flex flex-col items-center px-6 py-14 text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
            <Building2 className="h-6 w-6" />
          </span>
          <p className="mt-4 text-base font-semibold text-slate-900">No chambers yet</p>
          <p className="mt-1 max-w-sm text-sm text-slate-500">
            Add the place where you see patients. Its area, fee and visiting hours appear on your
            public profile and open up online booking.
          </p>
        </Card>
      ) : null}

      {chambers.map((chamber) =>
        editing === chamber.id ? (
          <Card key={chamber.id}>
            <CardHeader title={`Edit ${chamber.name}`} />
            <CardBody>
              <ChamberForm
                basePath={basePath}
                hospitals={hospitals}
                id={chamber.id}
                initialValues={toInput(chamber)}
                currency={currency}
                onDone={close}
              />
            </CardBody>
          </Card>
        ) : (
          <Card key={chamber.id} className={cn("p-5 sm:p-6", !chamber.isActive && "bg-slate-50")}>
            <div className="flex flex-wrap items-start justify-between gap-4">
              <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                  <h2 className={cn("text-base font-semibold", chamber.isActive ? "text-slate-900" : "text-slate-500")}>{chamber.name}</h2>
                  {chamber.isActive ? null : (
                    <span className="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Switched off</span>
                  )}
                </div>
                <p className="mt-1.5 flex items-start gap-2 text-sm text-slate-600">
                  <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                  {chamber.address}, {chamber.area}, {chamber.city}
                </p>
                <p className="mt-1 flex items-center gap-2 text-sm text-slate-600">
                  <Phone className="h-4 w-4 shrink-0 text-slate-400" />
                  {chamber.phone}
                </p>
              </div>
              <div className="flex items-center gap-3">
                <span className="flex items-center gap-2 text-sm text-slate-600">
                  <Switch
                    checked={chamber.isActive}
                    label={`${chamber.isActive ? "Switch off" : "Switch on"} ${chamber.name}`}
                    disabled={isPending || editing !== null}
                    onChange={(active) => toggle(chamber, active)}
                  />
                  {chamber.isActive ? "Open" : "Off"}
                </span>
                <Button
                  variant="secondary"
                  size="sm"
                  disabled={editing !== null}
                  onClick={() => setEditing(chamber.id)}
                >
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
            </div>
            <dl className="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-4">
              <div>
                <dt className="text-xs uppercase tracking-wider text-slate-500">Fee</dt>
                <dd className="mt-1 text-sm font-semibold text-slate-900">
                  {formatCurrency(chamber.fee, currency)}
                </dd>
              </div>
              <div>
                <dt className="text-xs uppercase tracking-wider text-slate-500">Per patient</dt>
                <dd className="mt-1 text-sm font-semibold text-slate-900">
                  {chamber.slotMinutes} minutes
                </dd>
              </div>
              <div>
                <dt className="text-xs uppercase tracking-wider text-slate-500">Online booking</dt>
                <dd className="mt-1 text-sm font-semibold text-slate-900">
                  {chamber.booking.autoConfirm ? "Auto-confirm" : "Manual approval"}
                </dd>
                <dd className="text-xs text-slate-500">
                  {chamber.booking.dailyLimit > 0 ? `${chamber.booking.dailyLimit} per day` : "No daily limit"} ·{" "}
                  {chamber.booking.advanceDays} days ahead
                </dd>
              </div>
              <div>
                <dt className="text-xs uppercase tracking-wider text-slate-500">Visiting hours</dt>
                {summarizeSchedule(chamber.schedule).map((group) => (
                  <dd key={group.days} className="mt-1 flex items-center gap-1.5 text-sm text-slate-700">
                    <Clock className="h-3.5 w-3.5 text-slate-400" />
                    <span className="font-medium">{group.days}</span> {group.hours}
                  </dd>
                ))}
              </div>
            </dl>
          </Card>
        ),
      )}

      {editing === NEW_CHAMBER ? (
        <Card>
          <CardHeader title="New chamber" description="Add a location where you see patients." />
          <CardBody>
            <ChamberForm
              basePath={basePath}
              id={null}
              initialValues={emptyChamber}
              currency={currency}
              hospitals={hospitals}
              onDone={close}
            />
          </CardBody>
        </Card>
      ) : (
        <Button disabled={editing !== null} onClick={() => setEditing(NEW_CHAMBER)}>
          <Plus className="h-4 w-4" />
          Add chamber
        </Button>
      )}
    </div>
  );
}
