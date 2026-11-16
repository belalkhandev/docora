import { useState, useTransition, type ReactNode } from "react";
import { Head, Link } from "@inertiajs/react";
import { ArrowLeft, Building2, CalendarCheck, Clock, MapPin, Pencil, Phone, Wallet } from "lucide-react";
import { setChamberActive } from "@/actions/doctors";
import { ChamberForm, type ChamberFormSection } from "@/components/dashboard/chamber-form";
import { toChamberInput } from "@/components/dashboard/chambers-manager";
import { PageHeader } from "@/components/layout/page-header";
import { Button, buttonStyles } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Modal } from "@/components/ui/modal";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { mapChamber } from "@/lib/map";
import { toastAction } from "@/lib/toast";
import { capitalize, cn, formatCurrency, formatTime } from "@/lib/utils";
import type { HospitalOption } from "@/types/hospital";

interface Props {
  chamber: Parameters<typeof mapChamber>[0];
  hospitals: HospitalOption[];
}

type EditableSection = Exclude<ChamberFormSection, "all" | "create">;

const MODAL_TITLES: Record<EditableSection, { title: string; description: string }> = {
  details: { title: "Edit chamber details", description: "Name, hospital, address and phone." },
  pricing: { title: "Edit fee and online booking", description: "Fee, consultation time and how patients book online." },
  schedule: { title: "Edit visiting hours", description: "Visiting days, sessions and patient limits." },
};

function Card({ title, icon, onEdit, children }: { title: string; icon: ReactNode; onEdit: () => void; children: ReactNode }) {
  return (
    <section className="rounded-lg border border-slate-200 bg-white">
      <header className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
        <h2 className="flex items-center gap-2 text-sm font-semibold text-slate-900">
          <span className="text-slate-400">{icon}</span>
          {title}
        </h2>
        <Button variant="secondary" size="sm" onClick={onEdit}>
          <Pencil className="h-3.5 w-3.5" />
          Edit
        </Button>
      </header>
      <div className="p-5">{children}</div>
    </section>
  );
}

function Item({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div>
      <dt className="text-xs font-semibold uppercase tracking-wider text-slate-500">{label}</dt>
      <dd className="mt-1 text-sm text-slate-900">{children}</dd>
    </div>
  );
}

export default function ChamberShow({ chamber: raw, hospitals }: Props) {
  const chamber = mapChamber(raw);
  const [editing, setEditing] = useState<EditableSection | null>(null);
  const [confirmActive, setConfirmActive] = useState<boolean | null>(null);
  const [isPending, startTransition] = useTransition();
  const hospital = hospitals.find((item) => item.slug === chamber.hospitalSlug);
  const openDays = chamber.schedule.filter((day) => day.isOpen);
  const close = () => setEditing(null);

  function applyActive() {
    if (confirmActive === null) return;
    const next = confirmActive;

    startTransition(async () => {
      await toastAction(setChamberActive(chamber.id, next, routes.dashboardChambers), next ? "Switching on…" : "Switching off…");
      setConfirmActive(null);
    });
  }

  return (
    <>
      <Head title={`${chamber.name} · Dashboard`} />
      <PageHeader
        title={chamber.name}
        actions={
          <Link href={routes.dashboardChambers} className={buttonStyles({ variant: "secondary", size: "sm" })}>
            <ArrowLeft className="h-4 w-4" />
            Back to chambers
          </Link>
        }
      />

      <div className="mx-auto max-w-4xl space-y-4">
        <Card title="Chamber details" icon={<Building2 className="h-4 w-4" />} onEdit={() => setEditing("details")}>
          <div className="flex flex-wrap items-start justify-between gap-4">
            <div className="min-w-0 space-y-1.5">
              <div className="flex flex-wrap items-center gap-2">
                <p className="text-base font-semibold text-slate-900">{chamber.name}</p>
                <span
                  className={cn(
                    "inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium",
                    chamber.isActive ? "bg-emerald-50 text-emerald-700" : "bg-slate-200 text-slate-600",
                  )}
                >
                  <span className={cn("h-1.5 w-1.5 rounded-full", chamber.isActive ? "bg-emerald-500" : "bg-slate-400")} />
                  {chamber.isActive ? "Open" : "Closed"}
                </span>
              </div>
              {hospital ? <p className="text-sm text-slate-600">{hospital.name}</p> : <p className="text-sm text-slate-500">Private chamber</p>}
              <p className="flex items-start gap-2 text-sm text-slate-600">
                <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                {chamber.address}, {chamber.area}, {chamber.city}
              </p>
              {chamber.phone ? (
                <p className="flex items-center gap-2 text-sm text-slate-600">
                  <Phone className="h-4 w-4 shrink-0 text-slate-400" />
                  {chamber.phone}
                </p>
              ) : null}
            </div>
            <span className="flex items-center gap-2 text-sm text-slate-600">
              <Switch
                checked={chamber.isActive}
                label={`${chamber.isActive ? "Close" : "Open"} ${chamber.name}`}
                disabled={isPending}
                onChange={(next) => setConfirmActive(next)}
              />
              {chamber.isActive ? "Open" : "Closed"}
            </span>
          </div>
        </Card>

        <Card title="Fee and online booking" icon={<Wallet className="h-4 w-4" />} onEdit={() => setEditing("pricing")}>
          <dl className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <Item label="Consultation fee">{formatCurrency(chamber.fee, "BDT")}</Item>
            <Item label="Average consultation">{chamber.slotMinutes} minutes</Item>
            <Item label="Booking approval">{chamber.booking.autoConfirm ? "Auto-confirm" : "Manual approval"}</Item>
            <Item label="Bookings per day">
              {chamber.booking.dailyLimit > 0 ? chamber.booking.dailyLimit : "No daily limit"}
            </Item>
            <Item label="Open for booking">{chamber.booking.advanceDays} days ahead</Item>
          </dl>
        </Card>

        <Card title="Visiting hours and sessions" icon={<CalendarCheck className="h-4 w-4" />} onEdit={() => setEditing("schedule")}>
          {openDays.length === 0 ? (
            <div className="flex flex-col items-center py-6 text-center">
              <span className="flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                <Clock className="h-5 w-5" />
              </span>
              <p className="mt-3 text-sm font-semibold text-slate-900">No visiting hours yet</p>
              <p className="mt-1 max-w-sm text-sm text-slate-500">Set the days you sit and the sessions with patient limits so patients can book.</p>
              <Button size="sm" className="mt-4" onClick={() => setEditing("schedule")}>
                Set visiting hours
              </Button>
            </div>
          ) : (
            <ul className="divide-y divide-slate-100">
              {chamber.schedule.map((day) => (
                <li key={day.day} className="flex flex-col gap-1 py-2.5 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:gap-6">
                  <span className={cn("w-28 shrink-0 text-sm font-medium", day.isOpen ? "text-slate-900" : "text-slate-400")}>
                    {capitalize(day.day)}
                  </span>
                  {day.isOpen ? (
                    <div className="space-y-1">
                      {day.sessions.map((session, index) => (
                        <p key={index} className="text-sm text-slate-700">
                          {formatTime(session.opensAt)} – {formatTime(session.closesAt)}
                          <span className="ml-2 text-xs text-slate-500">{session.limit} patients</span>
                        </p>
                      ))}
                    </div>
                  ) : (
                    <span className="text-sm text-slate-400">Closed</span>
                  )}
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>

      {editing ? (
        <Modal open onClose={close} title={MODAL_TITLES[editing].title} description={MODAL_TITLES[editing].description} className="max-w-3xl">
          <div className="px-6 py-5 sm:px-8">
            <ChamberForm
              key={editing}
              id={chamber.id}
              section={editing}
              initialValues={toChamberInput(chamber)}
              currency="BDT"
              hospitals={hospitals}
              onDone={close}
            />
          </div>
        </Modal>
      ) : null}

      <ConfirmDialog
        open={confirmActive !== null}
        pending={isPending}
        destructive={confirmActive === false}
        title={confirmActive ? "Open this chamber?" : "Close this chamber?"}
        description={
          confirmActive ? (
            <>
              <strong className="font-semibold text-slate-900">{chamber.name}</strong> will appear on your public profile again and
              patients can book online.
            </>
          ) : (
            <>
              <strong className="font-semibold text-slate-900">{chamber.name}</strong> will be hidden from your public profile and
              online booking. Your past appointments are kept.
            </>
          )
        }
        confirmLabel={confirmActive ? "Open chamber" : "Close chamber"}
        onConfirm={applyActive}
        onCancel={() => setConfirmActive(null)}
      />
    </>
  );
}
