import { Head } from "@inertiajs/react";
import { Building } from "lucide-react";
import { useState, useTransition } from "react";
import { acceptInvitation, declineInvitation, leaveOrganization, saveLetterheadChambers, saveMembershipPreferences, type MembershipPreferences } from "@/actions/org";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { FormModal } from "@/components/ui/form-modal";
import { Switch } from "@/components/ui/switch";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";

interface Invitation {
  id: number;
  organization: string;
  type: string;
  canTakeAppointments: boolean;
  expiresAt: string;
}

interface Membership {
  organizationId: number;
  organization: string;
  type: string;
  active: boolean;
  showOnOrgPage: boolean;
  catalogEnabled: boolean;
  canTakeAppointments: boolean;
  appointmentsEnabled: boolean;
  appointmentChambers: number[];
  joinedAt: string | null;
  letterhead: boolean;
  letterheadChambers: number[];
}

interface DoctorChamber {
  id: number;
  name: string;
  organization_id: number | null;
}

const defaults: MembershipPreferences = { showOnOrgPage: true, catalogEnabled: true, appointmentsEnabled: false, appointmentChambers: [] };

interface Props {
  invitations: unknown;
  memberships: unknown;
  consent: string[];
  chambers: DoctorChamber[];
}

const date = new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", year: "numeric" });

function PreferenceRows({ value, onChange, disabled, idPrefix, chambers }: { chambers: DoctorChamber[] | null; value: MembershipPreferences; onChange: (next: MembershipPreferences) => void; disabled?: boolean; idPrefix: string }) {
  const rows = [
    { key: "showOnOrgPage" as const, label: "List me on their public page", text: "Patients see you among the organization's doctors." },
    { key: "catalogEnabled" as const, label: "Show their medicines when I prescribe", text: "Their medicine list appears in your prescription search." },
    ...(chambers ? [{ key: "appointmentsEnabled" as const, label: "Let them manage my appointments", text: "Their front desk books, confirms and runs the queue in the chambers below, and they send and pay for the SMS." }] : []),
  ];
  const own = (chambers ?? []).filter((chamber) => chamber.organization_id === null);

  return (
    <div className="space-y-3">
      {rows.map((row) => (
        <div key={row.key} className="flex items-start justify-between gap-4">
          <label htmlFor={`${idPrefix}-${row.key}`} className="text-sm">
            <span className="font-medium text-slate-900">{row.label}</span>
            <span className="block text-slate-500">{row.text}</span>
          </label>
          <Switch id={`${idPrefix}-${row.key}`} label={row.label} checked={value[row.key]} disabled={disabled} onChange={(on) => onChange({ ...value, [row.key]: on })} />
        </div>
      ))}
      {chambers && value.appointmentsEnabled ? (
        <div className="rounded-lg border border-slate-200 px-4 py-3">
          <p className="text-sm font-medium text-slate-900">Your chambers they can take appointments for</p>
          <p className="text-xs text-slate-500">Chambers they add for you are included on their own. You still see and manage every appointment.</p>
          <div className="mt-2.5 flex flex-wrap gap-x-5 gap-y-2">
            {own.length === 0 ? <span className="text-sm text-slate-500">You have no chamber of your own yet.</span> : null}
            {own.map((chamber) => (
              <label key={chamber.id} className="inline-flex items-center gap-2 text-sm text-slate-700">
                <input
                  type="checkbox"
                  className="h-4 w-4 rounded border-slate-300 text-brand-600"
                  checked={value.appointmentChambers.includes(chamber.id)}
                  disabled={disabled}
                  onChange={(event) => onChange({ ...value, appointmentChambers: event.target.checked ? [...value.appointmentChambers, chamber.id] : value.appointmentChambers.filter((id) => id !== chamber.id) })}
                />
                {chamber.name}
              </label>
            ))}
          </div>
        </div>
      ) : null}
    </div>
  );
}

export default function DoctorOrganizations(props: Props) {
  const invitations = camel<Invitation[]>(props.invitations);
  const memberships = camel<Membership[]>(props.memberships);
  const [reviewing, setReviewing] = useState<Invitation | null>(null);
  const [choices, setChoices] = useState<MembershipPreferences>(defaults);
  const [leaving, setLeaving] = useState<Membership | null>(null);
  const [isPending, startTransition] = useTransition();

  function open(invitation: Invitation) {
    setChoices(defaults);
    setReviewing(invitation);
  }

  function accept() {
    if (!reviewing) return;
    startTransition(async () => {
      const result = await toastAction(acceptInvitation(reviewing.id, choices), "Joining…");
      if (result.ok) setReviewing(null);
    });
  }

  function decline(invitation: Invitation) {
    startTransition(async () => {
      await toastAction(declineInvitation(invitation.id), "Declining…");
    });
  }

  function save(membership: Membership, next: MembershipPreferences) {
    startTransition(async () => {
      await toastAction(saveMembershipPreferences(membership.organizationId, next), "Saving…");
    });
  }

  return (
    <>
      <Head title="Organizations · Docora" />
      <PageHeader title="Organizations" lead="Hospitals, diagnostic centres and other organizations you work with on Docora. Your patients and prescriptions always stay yours." />
      <div className="max-w-3xl space-y-4">
        {invitations.length > 0 ? (
          <Card>
            <CardHeader title="Invitations" />
            <ul className="divide-y divide-slate-100">
              {invitations.map((invitation) => (
                <li key={invitation.id} className="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                  <div>
                    <p className="font-medium text-slate-900">{invitation.organization}</p>
                    <p className="text-sm text-slate-500">
                      {invitation.type} · expires {date.format(new Date(invitation.expiresAt))}
                    </p>
                  </div>
                  <div className="flex gap-2">
                    <Button size="sm" variant="secondary" disabled={isPending} onClick={() => decline(invitation)}>
                      Decline
                    </Button>
                    <Button size="sm" disabled={isPending} onClick={() => open(invitation)}>
                      Review and accept
                    </Button>
                  </div>
                </li>
              ))}
            </ul>
          </Card>
        ) : null}

        {memberships.length === 0 && invitations.length === 0 ? (
          <Card>
            <CardBody className="flex flex-col items-center py-12 text-center">
              <Building className="h-8 w-8 text-slate-300" />
              <p className="mt-3 font-medium text-slate-900">No organizations yet</p>
              <p className="mt-1 max-w-sm text-sm text-slate-500">When an organization invites you, the invitation shows up here and by SMS.</p>
            </CardBody>
          </Card>
        ) : null}

        {memberships.map((membership) => (
          <Card key={membership.organizationId}>
            <CardHeader
              title={membership.organization}
              description={`${membership.type}${membership.joinedAt ? ` · member since ${date.format(new Date(membership.joinedAt))}` : ""}`}
              action={membership.active ? <Badge tone="success">Member</Badge> : <Badge tone="neutral">Paused by Docora</Badge>}
            />
            <CardBody className="space-y-4">
              <PreferenceRows
                idPrefix={`m-${membership.organizationId}`}
                value={{ showOnOrgPage: membership.showOnOrgPage, catalogEnabled: membership.catalogEnabled, appointmentsEnabled: membership.appointmentsEnabled, appointmentChambers: membership.appointmentChambers }}
                chambers={membership.canTakeAppointments ? props.chambers : null}
                disabled={isPending}
                onChange={(next) => save(membership, next)}
              />
              {membership.letterhead && props.chambers.length > 0 ? (
                <div className="border-t border-slate-100 pt-4">
                  <p className="text-sm font-medium text-slate-900">Print on their letterhead at</p>
                  <p className="text-sm text-slate-500">Prescriptions from these chambers print with {membership.organization}&apos;s letterhead instead of your own header.</p>
                  <div className="mt-2 flex flex-wrap gap-x-5 gap-y-2">
                    {props.chambers.map((chamber) => {
                      const checked = membership.letterheadChambers.includes(chamber.id);
                      return (
                        <label key={chamber.id} className="inline-flex items-center gap-2 text-sm text-slate-700">
                          <input
                            type="checkbox"
                            className="h-4 w-4 rounded border-slate-300 text-brand-600"
                            checked={checked}
                            disabled={isPending}
                            onChange={(event) =>
                              startTransition(async () => {
                                const next = event.target.checked ? [...membership.letterheadChambers, chamber.id] : membership.letterheadChambers.filter((id) => id !== chamber.id);
                                await toastAction(saveLetterheadChambers(membership.organizationId, next), "Saving…");
                              })
                            }
                          />
                          {chamber.name}
                        </label>
                      );
                    })}
                  </div>
                </div>
              ) : null}
              <div className="flex justify-end border-t border-slate-100 pt-4">
                <Button size="sm" variant="ghost" disabled={isPending} onClick={() => setLeaving(membership)}>
                  Leave organization
                </Button>
              </div>
            </CardBody>
          </Card>
        ))}
      </div>

      <FormModal
        open={reviewing !== null}
        onClose={() => setReviewing(null)}
        title={reviewing ? `Join ${reviewing.organization}` : ""}
        description="Before you join, here is what the organization can see and do."
        submitLabel="I agree, join"
        cancelLabel="Not now"
        pending={isPending}
        onSubmit={accept}
      >
        <ul className="list-disc space-y-1.5 rounded-lg bg-slate-50 py-4 pl-9 pr-4 text-sm text-slate-700">
          {props.consent.map((line) => (
            <li key={line}>{line}</li>
          ))}
        </ul>
        <PreferenceRows idPrefix="accept" value={choices} onChange={setChoices} disabled={isPending} chambers={reviewing?.canTakeAppointments ? props.chambers : null} />
      </FormModal>

      <ConfirmDialog
        open={leaving !== null}
        title="Leave organization"
        description={leaving ? `You leave ${leaving.organization} right away. Anything they paid for you stops, and their medicines disappear from your prescription search.` : ""}
        confirmLabel="Leave"
        destructive
        pending={isPending}
        onCancel={() => setLeaving(null)}
        onConfirm={() =>
          leaving &&
          startTransition(async () => {
            await toastAction(leaveOrganization(leaving.organizationId), "Leaving…");
            setLeaving(null);
          })
        }
      />
    </>
  );
}
