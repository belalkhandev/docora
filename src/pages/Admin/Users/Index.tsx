import { Head } from "@inertiajs/react";
import { useState, useTransition } from "react";
import { LogIn } from "lucide-react";
import { impersonateUser, setUserActive } from "@/actions/admin";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";
import type { Paginated } from "@/types/api";
import type { AdminUser } from "@/types/admin";

interface Props {
  users: unknown;
  selfId: number;
  filters: { search: string | null; role: string | null };
}

const homeFor = (role: string) => (role === "admin" ? "/admin" : role === "patient" ? "/" : role === "organization" ? "/org" : "/dashboard");

const roles = ["admin", "doctor", "assistant", "patient", "organization"].map((role) => ({ value: role, label: capitalize(role) }));

export default function AdminUsers({ users: raw, selfId, filters }: Props) {
  const users = camel<Paginated<AdminUser>>(raw);
  const [isPending, startTransition] = useTransition();
  const [target, setTarget] = useState<AdminUser | null>(null);

  function toggle(user: AdminUser) {
    startTransition(async () => {
      await toastAction(setUserActive(user.id, !user.isActive), "Updating user…");
    });
  }

  function viewAs() {
    if (!target) return;
    const user = target;

    startTransition(async () => {
      const result = await toastAction(impersonateUser(user.id), "Signing in as this user…");
      if (result.ok) window.location.assign(homeFor(user.role));
      else setTarget(null);
    });
  }

  return (
    <>
      <Head title="Users · Admin" />
      <PageHeader title="Users" />
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar
            path="/admin/users"
            search={{ value: filters.search, placeholder: "Name, email or phone" }}
            selects={[{ name: "role", value: filters.role, placeholder: "All roles", options: roles }]}
          />
        </div>
        <DataTable headers={[{ label: "Name" }, { label: "Email" }, { label: "Contact no" }, { label: "Role" }, { label: "Active" }, { label: "View as", align: "right" }]} isEmpty={users.data.length === 0} empty="No users found.">
          {users.data.map((user) => (
            <tr key={user.id}>
              <td className={`${cell} font-medium text-slate-900`}>{user.name}</td>
              <td className={cell}>{user.email}</td>
              <td className={`${cell} whitespace-nowrap`}>{user.phone || "—"}</td>
              <td className={cell}>{capitalize(user.role)}</td>
              <td className={cell}>
                <Button
                  size="sm"
                  variant="secondary"
                  disabled={isPending || (user.id === selfId && user.isActive)}
                  onClick={() => toggle(user)}
                  className={user.isActive ? "border-emerald-200 text-emerald-700" : "border-rose-200 text-rose-700"}
                >
                  {user.isActive ? "Active" : "Inactive"}
                </Button>
              </td>
              <td className={`${cell} text-right`}>
                <Button
                  size="icon"
                  variant="secondary"
                  disabled={isPending || user.id === selfId || !user.isActive}
                  onClick={() => setTarget(user)}
                  aria-label={`View the app as ${user.name}`}
                  title={user.id === selfId ? "This is you" : user.isActive ? "View the app as this user" : "Inactive accounts cannot be viewed"}
                >
                  <LogIn className="h-4 w-4" />
                </Button>
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination
          meta={users.meta}
          noun="users"
          hrefForPage={(page) => `/admin/users${queryString({ search: filters.search, role: filters.role, page })}`}
        />
      </Card>

      <ConfirmDialog
        open={target !== null}
        pending={isPending}
        title="View the app as this user?"
        description={
          <>
            You will see exactly what <strong className="font-semibold text-slate-900">{target?.name}</strong> sees and can act as them. A banner stays on
            screen with an Exit button to return to your own account.
          </>
        }
        confirmLabel="View as user"
        onConfirm={viewAs}
        onCancel={() => setTarget(null)}
      />
    </>
  );
}
