import { Head } from "@inertiajs/react";
import { UserPlus } from "lucide-react";
import { useState, useTransition, type FormEvent } from "react";
import { addStaff, removeStaff, setStaffRole, type StaffValues } from "@/actions/org";
import { cell, DataTable } from "@/components/admin/data-table";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Field, Input, Select } from "@/components/ui/field";
import { Modal } from "@/components/ui/modal";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";

interface StaffRow {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: string;
  isYou: boolean;
}

interface Props {
  staff: unknown;
  roles: { value: string; label: string }[];
  isOwner: boolean;
}

const roleHelp: Record<string, string> = {
  owner: "Everything, including other owners",
  admin: "Everything except changing owners",
  manager: "Doctors, seats, public page and reports",
  catalog: "Medicines and reports",
  viewer: "Reports only",
};

const empty: StaffValues = { name: "", email: "", phone: "", role: "manager" };

export default function OrgStaff(props: Props) {
  const staff = camel<StaffRow[]>(props.staff);
  const { roles, isOwner } = props;
  const assignable = roles.filter((role) => isOwner || role.value !== "owner");
  const labelFor = (value: string) => roles.find((role) => role.value === value)?.label ?? value;
  const [adding, setAdding] = useState(false);
  const [values, setValues] = useState(empty);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [removing, setRemoving] = useState<StaffRow | null>(null);
  const [isPending, startTransition] = useTransition();

  function set<K extends keyof StaffValues>(key: K, value: StaffValues[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function submitAdd(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const result = await toastAction(addStaff(values), "Adding…");
      if (result.ok) {
        setAdding(false);
        setValues(empty);
        setErrors({});
      } else setErrors(result.fieldErrors);
    });
  }

  function changeRole(member: StaffRow, role: string) {
    startTransition(async () => {
      await toastAction(setStaffRole(member.id, role), "Saving…");
    });
  }

  return (
    <>
      <Head title="Staff · Docora" />
      <PageHeader
        title="Staff"
        lead="People who can sign in to this organization panel."
        actions={
          <Button size="sm" onClick={() => setAdding(true)}>
            <UserPlus className="h-4 w-4" />
            Add staff
          </Button>
        }
      />
      <Card>
        <DataTable headers={[{ label: "Name" }, { label: "Role" }, { label: "", align: "right" }]} isEmpty={staff.length === 0} empty="No staff yet.">
          {staff.map((member) => {
            const locked = member.role === "owner" && !isOwner;
            return (
              <tr key={member.id}>
                <td className={cell}>
                  <div className="font-medium text-slate-900">
                    {member.name} {member.isYou ? <Badge tone="neutral">You</Badge> : null}
                  </div>
                  <div className="text-xs text-slate-500">
                    {member.email}
                    {member.phone ? ` · ${member.phone}` : ""}
                  </div>
                </td>
                <td className={cell}>
                  {locked ? (
                    labelFor(member.role)
                  ) : (
                    <Select aria-label={`Role for ${member.name}`} value={member.role} disabled={isPending} onChange={(event) => changeRole(member, event.target.value)}>
                      {assignable.map((role) => (
                        <option key={role.value} value={role.value}>
                          {role.label}
                        </option>
                      ))}
                    </Select>
                  )}
                </td>
                <td className={`${cell} text-right`}>
                  {locked ? null : (
                    <Button size="sm" variant="ghost" disabled={isPending} onClick={() => setRemoving(member)}>
                      Remove
                    </Button>
                  )}
                </td>
              </tr>
            );
          })}
        </DataTable>
      </Card>

      <Modal open={adding} onClose={() => setAdding(false)} title="Add staff" description="If they are new to Docora, we create their login and send the password to their phone.">
        <form onSubmit={submitAdd} noValidate className="space-y-4">
          <Field label="Full name" htmlFor="s-name" error={errors.name}>
            <Input id="s-name" value={values.name} onChange={(event) => set("name", event.target.value)} aria-invalid={Boolean(errors.name)} />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Email" htmlFor="s-email" error={errors.email}>
              <Input id="s-email" type="email" value={values.email} onChange={(event) => set("email", event.target.value)} aria-invalid={Boolean(errors.email)} />
            </Field>
            <Field label="Mobile number" htmlFor="s-phone" error={errors.phone}>
              <Input id="s-phone" type="tel" value={values.phone} onChange={(event) => set("phone", event.target.value)} aria-invalid={Boolean(errors.phone)} />
            </Field>
          </div>
          <Field label="Role" htmlFor="s-role" error={errors.role} hint={roleHelp[values.role]}>
            <Select id="s-role" value={values.role} onChange={(event) => set("role", event.target.value)}>
              {assignable.map((role) => (
                <option key={role.value} value={role.value}>
                  {role.label}
                </option>
              ))}
            </Select>
          </Field>
          <div className="flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setAdding(false)}>
              Cancel
            </Button>
            <Button type="submit" disabled={isPending}>
              Add staff
            </Button>
          </div>
        </form>
      </Modal>

      <ConfirmDialog
        open={removing !== null}
        title="Remove staff member"
        description={removing ? `${removing.name} loses access to this organization panel.` : ""}
        confirmLabel="Remove"
        destructive
        pending={isPending}
        onCancel={() => setRemoving(null)}
        onConfirm={() =>
          removing &&
          startTransition(async () => {
            await toastAction(removeStaff(removing.id), "Removing…");
            setRemoving(null);
          })
        }
      />
    </>
  );
}
