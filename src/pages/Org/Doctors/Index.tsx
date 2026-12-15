import { Head } from "@inertiajs/react";
import { Send, UserPlus } from "lucide-react";
import { useState, useTransition, type FormEvent } from "react";
import { assignSeat, cancelInvitation, inviteDoctor, removeDoctor, resendInvitation } from "@/actions/org";
import { cell, DataTable } from "@/components/admin/data-table";
import { PageHeader } from "@/components/layout/page-header";
import { Avatar } from "@/components/ui/avatar";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Field, Input, Select } from "@/components/ui/field";
import { Modal } from "@/components/ui/modal";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";

interface DoctorRow {
  id: number;
  doctorId: number;
  name: string;
  firstName: string;
  lastName: string;
  photo: string | null;
  specialty: string | null;
  registrationNumber: string | null;
  phone: string | null;
  profileStatus: "draft" | "pending" | "published";
  showOnOrgPage: boolean;
  catalogEnabled: boolean;
  joinedAt: string | null;
  subscriptionId: number | null;
}

interface InvitationRow {
  id: number;
  phone: string;
  doctor: string | null;
  expiresAt: string;
  expired: boolean;
  sentAt: string | null;
}

interface SeatPlan {
  id: number;
  label: string;
  seats: number;
  used: number;
  endsAt: string;
}

interface Props {
  doctors: unknown;
  invitations: unknown;
  subscriptions: unknown;
  canManage: boolean;
  canInvite: boolean;
  canAssignSeats: boolean;
}

const date = new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", year: "numeric" });
const profileTone = { published: "success", pending: "warning", draft: "neutral" } as const;

export default function OrgDoctors(props: Props) {
  const doctors = camel<DoctorRow[]>(props.doctors);
  const invitations = camel<InvitationRow[]>(props.invitations);
  const plans = camel<SeatPlan[]>(props.subscriptions);
  const { canManage, canInvite, canAssignSeats } = props;
  const [inviting, setInviting] = useState(false);
  const [by, setBy] = useState<"phone" | "bmdc">("phone");
  const [value, setValue] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [removing, setRemoving] = useState<DoctorRow | null>(null);
  const [isPending, startTransition] = useTransition();

  function submitInvite(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const result = await toastAction(inviteDoctor(by, value), "Sending invitation…");
      if (result.ok) {
        setInviting(false);
        setValue("");
        setError(null);
      } else setError(Object.values(result.fieldErrors)[0] ?? result.message);
    });
  }

  function act(task: () => Promise<unknown>) {
    startTransition(async () => {
      await task();
    });
  }

  return (
    <>
      <Head title="Doctors · Docora" />
      <PageHeader
        title="Doctors"
        lead="Doctors join your organization only after they accept your invitation."
        actions={
          canManage ? (
            <Button size="sm" disabled={!canInvite} onClick={() => setInviting(true)} title={canInvite ? undefined : "Available once Docora approves your organization"}>
              <UserPlus className="h-4 w-4" />
              Invite doctor
            </Button>
          ) : null
        }
      />
      <div className="space-y-4">
        {!canInvite ? (
          <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">You can invite doctors once Docora approves your organization.</div>
        ) : null}

        <Card>
          <CardHeader title="Members" description={`${doctors.length} ${doctors.length === 1 ? "doctor" : "doctors"}`} />
          <DataTable
            headers={[{ label: "Doctor" }, { label: "BMDC no." }, { label: "Profile" }, { label: "Seat" }, { label: "Joined" }, ...(canManage ? [{ label: "", align: "right" as const }] : [])]}
            isEmpty={doctors.length === 0}
            empty="No doctors yet. Invite one to get started."
          >
            {doctors.map((doctor) => (
              <tr key={doctor.id}>
                <td className={cell}>
                  <div className="flex items-center gap-3">
                    <Avatar firstName={doctor.firstName} lastName={doctor.lastName} src={doctor.photo} className="object-top" />
                    <div>
                      <div className="font-medium text-slate-900">{doctor.name}</div>
                      <div className="text-xs text-slate-500">{doctor.specialty ?? "Specialty not set"}</div>
                    </div>
                  </div>
                </td>
                <td className={cell}>{doctor.registrationNumber ?? "—"}</td>
                <td className={cell}>
                  <Badge tone={profileTone[doctor.profileStatus]}>{doctor.profileStatus === "published" ? "Published" : doctor.profileStatus === "pending" ? "In review" : "Draft"}</Badge>
                </td>
                <td className={cell}>
                  {canAssignSeats ? (
                    <Select
                      aria-label={`Seat for ${doctor.name}`}
                      value={doctor.subscriptionId ?? ""}
                      disabled={isPending}
                      onChange={(event) => act(() => toastAction(assignSeat(doctor.id, event.target.value === "" ? null : Number(event.target.value)), "Saving…"))}
                    >
                      <option value="">No seat</option>
                      {plans.map((plan) => (
                        <option key={plan.id} value={plan.id} disabled={plan.used >= plan.seats && plan.id !== doctor.subscriptionId}>
                          {plan.label} ({plan.used}/{plan.seats})
                        </option>
                      ))}
                    </Select>
                  ) : (
                    (plans.find((plan) => plan.id === doctor.subscriptionId)?.label ?? (doctor.subscriptionId ? "Seat" : "—"))
                  )}
                </td>
                <td className={cell}>{doctor.joinedAt ? date.format(new Date(doctor.joinedAt)) : "—"}</td>
                {canManage ? (
                  <td className={`${cell} text-right`}>
                    <Button size="sm" variant="ghost" disabled={isPending} onClick={() => setRemoving(doctor)}>
                      Remove
                    </Button>
                  </td>
                ) : null}
              </tr>
            ))}
          </DataTable>
        </Card>

        {invitations.length > 0 ? (
          <Card>
            <CardHeader title="Invitations" description="Waiting for the doctor to accept. Invitations expire after 7 days." />
            <DataTable
              headers={[{ label: "Doctor" }, { label: "Status" }, { label: "Expires" }, ...(canManage ? [{ label: "", align: "right" as const }] : [])]}
              isEmpty={false}
              empty=""
            >
              {invitations.map((invitation) => (
                <tr key={invitation.id}>
                  <td className={cell}>
                    <div className="font-medium text-slate-900">{invitation.doctor ?? "Not on Docora yet"}</div>
                    <div className="text-xs text-slate-500">{invitation.phone}</div>
                  </td>
                  <td className={cell}>{invitation.expired ? <Badge tone="neutral">Expired</Badge> : <Badge tone="warning">Waiting</Badge>}</td>
                  <td className={cell}>{date.format(new Date(invitation.expiresAt))}</td>
                  {canManage ? (
                    <td className={cell}>
                      <div className="flex justify-end gap-1">
                        <Button size="sm" variant="ghost" disabled={isPending || !canInvite} onClick={() => act(() => toastAction(resendInvitation(invitation.id), "Sending…"))}>
                          <Send className="h-4 w-4" />
                          Resend
                        </Button>
                        <Button size="sm" variant="ghost" disabled={isPending} onClick={() => act(() => toastAction(cancelInvitation(invitation.id), "Cancelling…"))}>
                          Cancel
                        </Button>
                      </div>
                    </td>
                  ) : null}
                </tr>
              ))}
            </DataTable>
          </Card>
        ) : null}
      </div>

      <Modal
        open={inviting}
        onClose={() => setInviting(false)}
        title="Invite a doctor"
        description="We send the doctor an SMS. If they are not on Docora yet, the link lets them sign up first."
      >
        <form onSubmit={submitInvite} noValidate className="space-y-4">
          <div className="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Invite by">
            {(["phone", "bmdc"] as const).map((option) => (
              <button
                key={option}
                type="button"
                role="radio"
                aria-checked={by === option}
                onClick={() => {
                  setBy(option);
                  setError(null);
                }}
                className={`h-10 rounded-md border text-sm font-medium ${by === option ? "border-brand-600 bg-brand-50 text-brand-700" : "border-slate-200 text-slate-600 hover:border-slate-300"}`}
              >
                {option === "phone" ? "Mobile number" : "BMDC number"}
              </button>
            ))}
          </div>
          <Field label={by === "phone" ? "Doctor's mobile number" : "BMDC registration no."} htmlFor="invite-value" error={error ?? undefined}>
            <Input
              id="invite-value"
              value={value}
              onChange={(event) => setValue(event.target.value)}
              placeholder={by === "phone" ? "01XXXXXXXXX" : "e.g. A-12345"}
              inputMode={by === "phone" ? "tel" : "text"}
              aria-invalid={Boolean(error)}
              autoFocus
            />
          </Field>
          <CardBody className="flex justify-end gap-2 p-0">
            <Button variant="secondary" onClick={() => setInviting(false)}>
              Cancel
            </Button>
            <Button type="submit" disabled={isPending || value.trim() === ""}>
              Send invitation
            </Button>
          </CardBody>
        </form>
      </Modal>

      <ConfirmDialog
        open={removing !== null}
        title="Remove doctor"
        description={removing ? `${removing.name} leaves your organization right away. Their own account, patients and prescriptions stay with them.` : ""}
        confirmLabel="Remove"
        destructive
        pending={isPending}
        onCancel={() => setRemoving(null)}
        onConfirm={() =>
          removing &&
          act(async () => {
            await toastAction(removeDoctor(removing.id), "Removing…");
            setRemoving(null);
          })
        }
      />
    </>
  );
}
