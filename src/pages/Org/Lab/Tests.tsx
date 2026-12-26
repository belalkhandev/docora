import { Head } from "@inertiajs/react";
import { Pencil, Plus } from "lucide-react";
import { useEffect, useState, useTransition } from "react";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { Pager } from "@/components/ui/pager";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { api, camel } from "@/lib/api/client";
import { formatTaka } from "@/lib/billing";
import { saveLabTest, type LabTest } from "@/lib/lab";
import { toastAction } from "@/lib/toast";
import type { PaginationMeta } from "@/types/api";

type TestRow = LabTest & { isActive: boolean };

interface Props {
  tests: unknown;
  pagination: unknown;
  filters: { search: string | null };
}

const blank = { name: "", price: "", isActive: true };

export default function OrgLabTests({ tests: rawTests, pagination, filters }: Props) {
  const tests = camel<TestRow[]>(rawTests);
  const [editing, setEditing] = useState<TestRow | "new" | null>(null);
  const [values, setValues] = useState(blank);
  const [names, setNames] = useState<string[]>([]);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();
  const term = values.name.trim();

  useEffect(() => {
    if (editing === null || term.length < 2) return;
    let current = true;
    const timer = setTimeout(() => {
      api<string[]>(`${routes.orgLabTests}/names`, { query: { q: term }, raw: true })
        .then((found) => current && setNames(found))
        .catch(() => undefined);
    }, 250);
    return () => {
      current = false;
      clearTimeout(timer);
    };
  }, [term, editing]);

  function open(test: TestRow | "new") {
    setValues(test === "new" ? blank : { name: test.name, price: String(test.price), isActive: test.isActive });
    setErrors({});
    setNames([]);
    setEditing(test);
  }

  function save() {
    startTransition(async () => {
      const result = await toastAction(saveLabTest(editing === "new" || editing === null ? null : editing.id, values), "Saving…");
      if (result.ok) setEditing(null);
      else setErrors(result.fieldErrors);
    });
  }

  return (
    <>
      <Head title="Lab tests · Docora" />
      <PageHeader
        title="Tests and prices"
        crumbs={["Lab", "Tests and prices"]}
        actions={
          <Button onClick={() => open("new")}>
            <Plus className="h-4 w-4" />
            Add test
          </Button>
        }
      />
      <Card>
        <div className="border-b border-slate-100 p-4">
          <FilterBar path={routes.orgLabTests} search={{ value: filters.search, placeholder: "Search tests" }} />
        </div>
        <DataTable headers={[{ label: "Test" }, { label: "Price", align: "right" }, { label: "Status" }, { label: "", align: "right" }]} minWidth={520} isEmpty={tests.length === 0} empty={filters.search ? "No tests match your search." : "No tests yet. Add the tests your lab does, with their prices."}>
          {tests.map((test) => (
            <tr key={test.id}>
              <td className={`${cell} font-medium text-slate-900`}>{test.name}</td>
              <td className={`${cell} text-right tabular-nums text-slate-900`}>{formatTaka(test.price)}</td>
              <td className={cell}>{test.isActive ? <Badge tone="success">On</Badge> : <Badge>Off</Badge>}</td>
              <td className={`${cell} text-right`}>
                <Button size="icon" variant="ghost" title="Edit" aria-label={`Edit ${test.name}`} onClick={() => open(test)}>
                  <Pencil className="h-4 w-4" />
                </Button>
              </td>
            </tr>
          ))}
        </DataTable>
        <Pager meta={camel<PaginationMeta>(pagination)} noun="tests" className="border-t border-slate-100 px-5 py-3.5" hrefForPage={(page) => `${routes.orgLabTests}${queryString({ ...filters, page })}`} />
      </Card>

      <FormModal open={editing !== null} onClose={() => setEditing(null)} title={editing === "new" ? "Add test" : "Edit test"} submitLabel="Save" pending={isPending} onSubmit={save} className="max-w-md">
        <Field label="Test name" htmlFor="t-name" error={errors.name} hint="Pick a suggested name when you can. Tests a doctor prescribes then find their price.">
          <Input id="t-name" list="t-names" autoComplete="off" value={values.name} onChange={(event) => setValues({ ...values, name: event.target.value })} />
          <datalist id="t-names">
            {names.map((name) => (
              <option key={name} value={name} />
            ))}
          </datalist>
        </Field>
        <Field label="Price (taka)" htmlFor="t-price" error={errors.price}>
          <Input id="t-price" type="number" min={0} step="any" inputMode="decimal" value={values.price} onChange={(event) => setValues({ ...values, price: event.target.value })} />
        </Field>
        <label className="flex items-center gap-2.5 text-sm text-slate-700">
          <input type="checkbox" className="h-4 w-4 rounded border-slate-300 text-brand-600" checked={values.isActive} onChange={(event) => setValues({ ...values, isActive: event.target.checked })} />
          We offer this test now
        </label>
      </FormModal>
    </>
  );
}
