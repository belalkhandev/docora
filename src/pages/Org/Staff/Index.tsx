import { Head } from "@inertiajs/react";
import { KeyRound, UserPlus } from "lucide-react";
import { useState, useTransition } from "react";
import { addStaff, removeStaff, saveStaffAccess, type StaffValues } from "@/actions/org";
import { cell, DataTable } from "@/components/admin/data-table";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Field, Input, Select } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";

interface StaffRow {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: string;
  permissions: string[];
  isYou: boolean;
}

interface Role {
  value: string;
  label: string;
  fixed: boolean;
  permissions: string[];
}

interface Permission {
  value: string;
  label: string;
  grantable: boolean;
}

interface Props {
  staff: unknown;
  roles: Role[];
  permissions: Permission[];
  isOwner: boolean;
}

const roleHelp: Record<string, string> = {
  owner: "Everything, including other owners",
  admin: "Everything except changing owners",
  manager: "Doctors, seats, appointments, patient bills, lab, SMS, public page and reports",
  reception: "Takes appointments and payments, runs the live queue and hands out lab reports",
  lab: "Lab samples and reports only",
  catalog: "Medicines, investigations, other lists and reports",
  viewer: "Reports only",
};

type Access = { role: string; permissions: string[] };

const emptyPerson = { name: "", email: "", phone: "" };

function AccessFields({ value, onChange, roles, permissions, error }: { value: Access; onChange: (next: Access) => void; roles: Role[]; permissions: Permission[]; error?: string }) {
  const role = roles.find((item) => item.value === value.role);

  return (
    <>
      <Field label="Role" htmlFor="s-role" error={error} hint={roleHelp[value.role]}>
        <Select
          id="s-role"
          value={value.role}
          onChange={(event) => onChange({ role: event.target.value, permissions: roles.find((item) => item.value === event.target.value)?.permissions ?? [] })}
        >
          {roles.map((item) => (
            <option key={item.value} value={item.value}>
              {item.label}
            </option>
          ))}
        </Select>
      </Field>
      {role && !role.fixed ? (
        <fieldset>
          <legend className="text-sm font-medium text-slate-700">What they can do</legend>
          <p className="mt-0.5 text-xs text-slate-500">Starts from the role. Tick or untick to fit this person.</p>
          <div className="mt-3 grid gap-2 sm:grid-cols-2">
            {permissions.map((permission) => (
              <label key={permission.value} className="flex items-start gap-2.5 rounded-lg border border-slate-200 px-3 py-2.5 text-sm text-slate-700 has-[:checked]:border-brand-200 has-[:checked]:bg-brand-50/60">
                <input
                  type="checkbox"
                  className="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600"
                  checked={value.permissions.includes(permission.value)}
                  disabled={!permission.grantable}
                  onChange={(event) =>
                    onChange({ ...value, permissions: event.target.checked ? [...value.permissions, permission.value] : value.permissions.filter((item) => item !== permission.value) })
                  }
                />
                {permission.label}
              </label>
            ))}
          </div>
        </fieldset>
      ) : null}
    </>
  );
}

export default function OrgStaff(props: Props) {
  const staff = camel<StaffRow[]>(props.staff);
  const { roles, permissions, isOwner } = props;
  const grantable = new Set(permissions.filter((item) => item.grantable).map((item) => item.value));
  const listed = new Set(permissions.map((item) => item.value));
  const canGrant = (values: string[]) => values.every((value) => !listed.has(value) || grantable.has(value));
  const assignable = roles.filter((role) => (isOwner || role.value !== "owner") && canGrant(role.permissions));
  const roleOf = (value: string) => roles.find((role) => role.value === value);
  const [adding, setAdding] = useState(false);
  const [editing, setEditing] = useState<StaffRow | null>(null);
  const [person, setPerson] = useState(emptyPerson);
  const [access, setAccess] = useState<Access>({ role: "", permissions: [] });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [removing, setRemoving] = useState<StaffRow | null>(null);
  const [isPending, startTransition] = useTransition();
  const chosen = roleOf(access.role)?.fixed ? null : access.permissions;

  function openAdd() {
    const role = assignable.find((item) => item.value === "reception") ?? assignable[0];
    setPerson(emptyPerson);
    setAccess({ role: role?.value ?? "", permissions: role?.permissions ?? [] });
    setErrors({});
    setAdding(true);
  }

  function openEdit(member: StaffRow) {
    setAccess({ role: member.role, permissions: member.permissions });
    setErrors({});
    setEditing(member);
  }

  function submitAdd() {
    const values: StaffValues = { ...person, role: access.role, permissions: chosen };
    startTransition(async () => {
      const result = await toastAction(addStaff(values), "Adding…");
      if (result.ok) setAdding(false);
      else setErrors(result.fieldErrors);
    });
  }

  function submitAccess() {
    if (!editing) return;
    startTransition(async () => {
      const result = await toastAction(saveStaffAccess(editing.id, access.role, chosen), "Saving…");
      if (result.ok) setEditing(null);
      else setErrors(result.fieldErrors);
    });
  }

  return (
    <>
      <Head title="Staff · Docora" />
      <PageHeader
        title="Staff"
        lead="People who can sign in to this organization panel, and what each of them can do."
        actions={
          <Button size="sm" onClick={openAdd} disabled={assignable.length === 0}>
            <UserPlus className="h-4 w-4" />
            Add staff
          </Button>
        }
      />
      <Card>
        <DataTable headers={[{ label: "Name" }, { label: "Role" }, { label: "Access" }, { label: "", align: "right" }]} isEmpty={staff.length === 0} empty="No staff yet.">
          {staff.map((member) => {
            const role = roleOf(member.role);
            const locked = (member.role === "owner" && !isOwner) || !canGrant(member.permissions);
            const shown = permissions.filter((permission) => member.permissions.includes(permission.value));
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
                <td className={cell}>{role?.label ?? member.role}</td>
                <td className={`${cell} max-w-md text-xs text-slate-500`}>{role?.fixed ? "Everything" : shown.map((permission) => permission.label).join(", ") || "Nothing yet"}</td>
                <td className={cell}>
                  {locked ? null : (
                    <div className="flex justify-end gap-1">
                      <Button size="sm" variant="ghost" disabled={isPending} onClick={() => openEdit(member)}>
                        <KeyRound className="h-4 w-4" />
                        Access
                      </Button>
                      <Button size="sm" variant="ghost" disabled={isPending} onClick={() => setRemoving(member)}>
                        Remove
                      </Button>
                    </div>
                  )}
                </td>
              </tr>
            );
          })}
        </DataTable>
      </Card>

      <FormModal
        open={adding}
        onClose={() => setAdding(false)}
        title="Add staff"
        description="If they are new to Docora, we create their login and send an SMS. They set their own password."
        submitLabel="Add staff"
        pending={isPending}
        disabled={chosen !== null && chosen.length === 0}
        onSubmit={submitAdd}
        className="max-w-2xl"
      >
        <Field label="Full name" htmlFor="s-name" error={errors.name}>
          <Input id="s-name" value={person.name} onChange={(event) => setPerson({ ...person, name: event.target.value })} aria-invalid={Boolean(errors.name)} autoFocus />
        </Field>
        <div className="grid gap-5 sm:grid-cols-2">
          <Field label="Email" htmlFor="s-email" error={errors.email}>
            <Input id="s-email" type="email" value={person.email} onChange={(event) => setPerson({ ...person, email: event.target.value })} aria-invalid={Boolean(errors.email)} />
          </Field>
          <Field label="Mobile number" htmlFor="s-phone" error={errors.phone}>
            <Input id="s-phone" type="tel" value={person.phone} onChange={(event) => setPerson({ ...person, phone: event.target.value })} aria-invalid={Boolean(errors.phone)} />
          </Field>
        </div>
        <AccessFields value={access} onChange={setAccess} roles={assignable} permissions={permissions} error={errors.role ?? errors.permissions} />
      </FormModal>

      <FormModal
        open={editing !== null}
        onClose={() => setEditing(null)}
        title={editing ? `Access for ${editing.name}` : ""}
        submitLabel="Save access"
        pending={isPending}
        disabled={chosen !== null && chosen.length === 0}
        onSubmit={submitAccess}
        className="max-w-2xl"
      >
        <AccessFields value={access} onChange={setAccess} roles={assignable} permissions={permissions} error={errors.role ?? errors.permissions} />
      </FormModal>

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
