"use client";

import { useState, useTransition } from "react";
import { Link } from "@inertiajs/react";
import { Building2, Clock, Eye, MapPin, Pencil, Phone, Plus, Trash2 } from "lucide-react";
import { deleteChamber, setChamberActive } from "@/actions/doctors";
import { PageHeader } from "@/components/layout/page-header";
import { Button, buttonStyles } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Switch } from "@/components/ui/switch";
import { toastAction } from "@/lib/toast";
import { summarizeSchedule } from "@/lib/doctors/helpers";
import { capitalize, cn, formatFee, formatTime } from "@/lib/utils";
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
  newHref?: string;
  detailsHref?: (id: number) => string;
  feeCanBeUnknown?: boolean;
}

type Confirmation = { kind: "toggle"; chamber: Chamber; active: boolean } | { kind: "delete"; chamber: Chamber };

const NEW_CHAMBER = "new";

export const emptyChamber: ChamberInput = {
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

export function toChamberInput(chamber: Chamber): ChamberInput {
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

function VisitingHours({ schedule, note }: { schedule: Chamber["schedule"]; note?: string | null }) {
  const open = schedule.filter((day) => day.isOpen);

  if (open.length === 0) return <p className={cn("text-sm", note ? "text-slate-700" : "text-slate-400")}>{note || "Not set"}</p>;

  const opens = open.map((day) => day.opensAt).sort()[0];
  const closes = open.map((day) => day.closesAt).sort().reverse()[0];

  return (
    <>
      <p className="text-sm font-medium text-slate-800">
        {open.map((day) => capitalize(day.day).slice(0, 3)).join(", ")}
      </p>
      <p className="flex items-center gap-1.5 text-xs text-slate-500">
        <Clock className="h-3.5 w-3.5 shrink-0 text-slate-400" />
        {formatTime(opens)} – {formatTime(closes)}
      </p>
    </>
  );
}

export function ChambersManager({
  chambers,
  currency,
  hospitals,
  basePath = routes.dashboardChambers,
  headerTitle,
  newHref,
  detailsHref,
  feeCanBeUnknown = false,
}: ChambersManagerProps) {
  const [editing, setEditing] = useState<number | typeof NEW_CHAMBER | null>(null);
  const [confirmation, setConfirmation] = useState<Confirmation | null>(null);
  const [isPending, startTransition] = useTransition();
  const close = () => setEditing(null);
  const dismiss = () => setConfirmation(null);
  const paged = Boolean(newHref && detailsHref);

  function confirm() {
    if (!confirmation) return;
    const current = confirmation;

    startTransition(async () => {
      if (current.kind === "delete") {
        await toastAction(deleteChamber(current.chamber.id, basePath), "Removing chamber…");
      } else {
        await toastAction(
          setChamberActive(current.chamber.id, current.active, basePath),
          current.active ? "Switching on…" : "Switching off…",
        );
      }
      dismiss();
    });
  }

  const addButton = paged ? (
    <Link href={newHref!} className={buttonStyles({ size: headerTitle ? "sm" : "md" })}>
      <Plus className="h-4 w-4" />
      Add chamber
    </Link>
  ) : (
    <Button size={headerTitle ? "sm" : "md"} disabled={editing !== null} onClick={() => setEditing(NEW_CHAMBER)}>
      <Plus className="h-4 w-4" />
      Add chamber
    </Button>
  );
  const columns = paged
    ? "lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1.8fr)_minmax(0,0.9fr)_minmax(0,1.4fr)_7rem_5.5rem]"
    : "lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1.6fr)_auto]";
  const label = "text-xs font-semibold uppercase tracking-wider text-slate-500";
  const busy = isPending || editing !== null;

  return (
    <div className="space-y-4">
      {headerTitle ? <PageHeader title={headerTitle} actions={addButton} /> : null}

      {editing === NEW_CHAMBER ? (
        <div className="rounded-lg border border-slate-200 bg-white p-5 sm:p-6">
          <h2 className="text-base font-semibold text-slate-900">New chamber</h2>
          <p className="mb-5 mt-0.5 text-sm text-slate-500">Add a location where you see patients.</p>
          <ChamberForm basePath={basePath} id={null} initialValues={feeCanBeUnknown ? { ...emptyChamber, fee: null } : emptyChamber} currency={currency} hospitals={hospitals} onDone={close} />
        </div>
      ) : null}

      {chambers.length === 0 && editing === null ? (
        <div className="flex flex-col items-center rounded-lg border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
            <Building2 className="h-6 w-6" />
          </span>
          <p className="mt-4 text-base font-semibold text-slate-900">No chambers yet</p>
          <p className="mt-1 max-w-sm text-sm text-slate-500">
            Add the place where you see patients. Its area, fee and visiting hours appear on your public profile and open up
            online booking.
          </p>
          {headerTitle ? null : <div className="mt-5">{addButton}</div>}
        </div>
      ) : null}

      {chambers.length > 0 || editing !== null ? (
        <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
          <div className={cn("hidden gap-6 border-b border-slate-100 bg-slate-50/60 px-5 py-3 lg:grid", columns)}>
            <span className={label}>Chamber</span>
            {paged ? <span className={label}>Address</span> : null}
            <span className={label}>Fee</span>
            {paged ? null : <span className={label}>Online booking</span>}
            <span className={label}>Visiting hours</span>
            {paged ? <span className={label}>Status</span> : null}
            <span className={cn(label, "text-right", paged ? null : "w-[17rem]")}>Actions</span>
          </div>
          <ul className="divide-y divide-slate-100">
            {chambers.map((chamber) =>
              editing === chamber.id ? (
                <li key={chamber.id} className="p-5 sm:p-6">
                  <h2 className="mb-5 text-base font-semibold text-slate-900">Edit {chamber.name}</h2>
                  <ChamberForm
                    basePath={basePath}
                    hospitals={hospitals}
                    id={chamber.id}
                    initialValues={toChamberInput(chamber)}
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
                      <h2 className={cn("text-sm font-semibold", chamber.isActive ? "text-slate-900" : "text-slate-500")}>
                        {paged ? (
                          <Link href={detailsHref!(chamber.id)} className="hover:text-brand-700 hover:underline">
                            {chamber.name}
                          </Link>
                        ) : (
                          chamber.name
                        )}
                      </h2>
                      {chamber.isActive || paged ? null : (
                        <span className="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Closed</span>
                      )}
                    </div>
                    {paged ? null : (
                      <p className="mt-1 flex items-start gap-2 text-sm text-slate-600">
                        <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        {chamber.address}, {chamber.area}, {chamber.city}
                      </p>
                    )}
                    {chamber.phone ? (
                      <p className="mt-0.5 flex items-center gap-2 text-sm text-slate-600">
                        <Phone className="h-4 w-4 shrink-0 text-slate-400" />
                        {chamber.phone}
                      </p>
                    ) : null}
                  </div>
                  {paged ? (
                    <div>
                      <p className={cn(label, "lg:hidden")}>Address</p>
                      <p className="flex items-start gap-2 text-sm text-slate-700">
                        <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                        <span>
                          {chamber.address}
                          <span className="block text-xs text-slate-500">
                            {chamber.area}, {chamber.city}
                          </span>
                        </span>
                      </p>
                    </div>
                  ) : null}
                  <div>
                    <p className={cn(label, "lg:hidden")}>Fee</p>
                    <p className="text-sm font-semibold text-slate-900">{formatFee(chamber.fee, currency)}</p>
                    <p className="text-xs text-slate-500">{chamber.slotMinutes} min average consultation</p>
                  </div>
                  {paged ? null : (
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
                  )}
                  <div>
                    <p className={cn(label, "lg:hidden")}>Visiting hours</p>
                    {paged ? (
                      <VisitingHours schedule={chamber.schedule} note={chamber.hoursNote} />
                    ) : (
                      summarizeSchedule(chamber.schedule).map((group) => (
                        <p key={group.days} className="flex items-center gap-1.5 text-sm text-slate-700">
                          <Clock className="h-3.5 w-3.5 shrink-0 text-slate-400" />
                          <span className="font-medium">{group.days}</span> {group.hours}
                        </p>
                      ))
                    )}
                  </div>
                  {paged ? (
                    <div>
                      <p className={cn(label, "mb-1 lg:hidden")}>Status</p>
                      <span className="flex items-center gap-2 text-sm text-slate-600">
                        <Switch
                          checked={chamber.isActive}
                          label={`${chamber.isActive ? "Close" : "Open"} ${chamber.name}`}
                          disabled={busy}
                          onChange={(active) => setConfirmation({ kind: "toggle", chamber, active })}
                        />
                        {chamber.isActive ? "Open" : "Closed"}
                      </span>
                    </div>
                  ) : null}
                  <div className={cn("flex items-center gap-2 lg:justify-end", paged ? null : "lg:w-[17rem]")}>
                    {paged ? null : (
                      <span className="mr-1 flex items-center gap-2 text-sm text-slate-600">
                        <Switch
                          checked={chamber.isActive}
                          label={`${chamber.isActive ? "Close" : "Open"} ${chamber.name}`}
                          disabled={busy}
                          onChange={(active) => setConfirmation({ kind: "toggle", chamber, active })}
                        />
                        {chamber.isActive ? "Open" : "Closed"}
                      </span>
                    )}
                    {paged ? (
                      <Link
                        href={detailsHref!(chamber.id)}
                        aria-label={`View ${chamber.name}`}
                        title="View details"
                        className={buttonStyles({ variant: "secondary", size: "icon" })}
                      >
                        <Eye className="h-4 w-4" />
                      </Link>
                    ) : (
                      <Button variant="secondary" size="sm" disabled={busy} onClick={() => setEditing(chamber.id)}>
                        <Pencil className="h-3.5 w-3.5" />
                        Edit
                      </Button>
                    )}
                    <Button
                      variant="danger"
                      size="icon"
                      className="border border-rose-200 bg-rose-50 hover:border-rose-300"
                      disabled={busy}
                      onClick={() => setConfirmation({ kind: "delete", chamber })}
                      aria-label={`Remove ${chamber.name}`}
                      title="Remove chamber"
                    >
                      <Trash2 className="h-4 w-4" />
                    </Button>
                  </div>
                </li>
              ),
            )}
          </ul>
        </div>
      ) : null}

      {headerTitle || chambers.length === 0 || editing === NEW_CHAMBER ? null : <div>{addButton}</div>}

      <ConfirmDialog
        open={confirmation !== null}
        pending={isPending}
        destructive={confirmation?.kind === "delete" || (confirmation?.kind === "toggle" && !confirmation.active)}
        title={
          confirmation?.kind === "delete"
            ? "Remove this chamber?"
            : confirmation?.kind === "toggle" && confirmation.active
              ? "Open this chamber?"
              : "Close this chamber?"
        }
        description={
          confirmation?.kind === "delete" ? (
            <>
              <strong className="font-semibold text-slate-900">{confirmation.chamber.name}</strong> will be removed and patients
              will no longer be able to book here.
            </>
          ) : confirmation?.kind === "toggle" && confirmation.active ? (
            <>
              <strong className="font-semibold text-slate-900">{confirmation.chamber.name}</strong> will appear on your public
              profile again and patients can book online.
            </>
          ) : confirmation ? (
            <>
              <strong className="font-semibold text-slate-900">{confirmation.chamber.name}</strong> will be hidden from your public
              profile and online booking. Your past appointments are kept.
            </>
          ) : null
        }
        confirmLabel={
          confirmation?.kind === "delete" ? "Remove chamber" : confirmation?.kind === "toggle" && confirmation.active ? "Open chamber" : "Close chamber"
        }
        onConfirm={confirm}
        onCancel={dismiss}
      />
    </div>
  );
}
