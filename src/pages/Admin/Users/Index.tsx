import { Head } from "@inertiajs/react";
import { useTransition } from "react";
import { setUserActive } from "@/actions/admin";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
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

const roles = ["admin", "doctor", "assistant", "patient"].map((role) => ({ value: role, label: capitalize(role) }));

export default function AdminUsers({ users: raw, selfId, filters }: Props) {
  const users = camel<Paginated<AdminUser>>(raw);
  const [isPending, startTransition] = useTransition();

  function toggle(user: AdminUser) {
    startTransition(async () => {
      await toastAction(setUserActive(user.id, !user.isActive), "Updating user…");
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
        <DataTable headers={[{ label: "Name" }, { label: "Contact" }, { label: "Role" }, { label: "Active" }]} isEmpty={users.data.length === 0} empty="No users found.">
          {users.data.map((user) => (
            <tr key={user.id}>
              <td className={`${cell} font-medium text-slate-900`}>{user.name}</td>
              <td className={cell}>
                {user.email}
                <p className="text-xs text-slate-500">{user.phone}</p>
              </td>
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
            </tr>
          ))}
        </DataTable>
        <Pagination
          meta={users.meta}
          noun="users"
          hrefForPage={(page) => `/admin/users${queryString({ search: filters.search, role: filters.role, page })}`}
        />
      </Card>
    </>
  );
}
