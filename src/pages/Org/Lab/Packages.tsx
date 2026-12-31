import { Head } from "@inertiajs/react";
import { Package, Plus } from "lucide-react";
import { useState, useTransition } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { LabSetupTabs } from "@/components/org/lab-setup-tabs";
import { panelClass } from "@/components/org/pathology-ui";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Field, Input } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { Switch } from "@/components/ui/switch";
import { camel } from "@/lib/api/client";
import { formatTaka } from "@/lib/billing";
import { saveSetup, type LabTest } from "@/lib/lab";
import { searchIn } from "@/lib/search";
import { toastAction } from "@/lib/toast";

interface TestPackage {
  id: number;
  name: string;
  price: number;
  isActive: boolean;
  tests: LabTest[];
}

const blank = { name: "", price: "", isActive: true, testIds: [] as number[] };

export default function OrgLabPackages({ packages: rawPackages, tests: offered }: { packages: unknown; tests: LabTest[] }) {
  const packages = camel<TestPackage[]>(rawPackages);
  const [editing, setEditing] = useState<TestPackage | "new" | null>(null);
  const [values, setValues] = useState(blank);
  const [term, setTerm] = useState("");
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();
  const own = editing && editing !== "new" ? editing.tests.filter((test) => !offered.some((item) => item.id === test.id)) : [];
  const tests = [...offered, ...own];
  const separately = tests.filter((test) => values.testIds.includes(test.id)).reduce((sum, test) => sum + test.price, 0);

  function open(item: TestPackage | "new") {
    setValues(item === "new" ? blank : { name: item.name, price: String(item.price), isActive: item.isActive, testIds: item.tests.map((test) => test.id) });
    setErrors({});
    setTerm("");
    setEditing(item);
  }

  function save() {
    startTransition(async () => {
      const result = await toastAction(saveSetup("packages", editing === "new" || editing === null ? null : editing.id, values), "Saving…");
      if (result.ok) setEditing(null);
      else setErrors(result.fieldErrors);
    });
  }

  return (
    <>
      <Head title="Packages · Docora" />
      <PageHeader
        title="Packages"
        crumbs={["Lab", "Packages"]}
        actions={
          <Button onClick={() => open("new")}>
            <Plus className="h-4 w-4" />
            Add package
          </Button>
        }
      />
      <LabSetupTabs />
      {packages.length === 0 ? (
        <div className={`${panelClass} py-14 text-center`}>
          <Package className="mx-auto h-8 w-8 text-slate-400" aria-hidden />
          <p className="mt-3 text-sm text-slate-600">No packages yet. A package sells several tests for one price.</p>
        </div>
      ) : (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {packages.map((item) => (
            <button key={item.id} type="button" onClick={() => open(item)} className={`${panelClass} flex flex-col text-left transition-shadow hover:ring-brand-400`}>
              <span className="flex w-full items-start justify-between gap-3">
                <span className="font-semibold text-slate-900">{item.name}</span>
                {item.isActive ? null : <Badge>Off</Badge>}
              </span>
              <span className="mt-2 flex flex-wrap gap-1">
                {item.tests.map((test) => (
                  <span key={test.id} className="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600">
                    {test.name}
                  </span>
                ))}
              </span>
              <span className="mt-auto pt-4 text-lg font-bold tabular-nums text-brand-700">{formatTaka(item.price)}</span>
            </button>
          ))}
        </div>
      )}

      <FormModal open={editing !== null} onClose={() => setEditing(null)} title={editing === "new" ? "Add package" : "Edit package"} submitLabel="Save" pending={isPending} onSubmit={save}>
        <div className="grid gap-4 sm:grid-cols-[1fr_140px]">
          <Field label="Package name" htmlFor="k-name" error={errors.name}>
            <Input id="k-name" value={values.name} onChange={(event) => setValues({ ...values, name: event.target.value })} />
          </Field>
          <Field label="Price (taka)" htmlFor="k-price" error={errors.price}>
            <Input id="k-price" type="number" min={0} step="any" inputMode="decimal" value={values.price} onChange={(event) => setValues({ ...values, price: event.target.value })} />
          </Field>
        </div>
        <Field label={`Tests (${values.testIds.length})`} htmlFor="k-search" error={errors.testIds} hint={values.testIds.length > 0 ? `${formatTaka(separately)} when bought one by one` : undefined}>
          <Input id="k-search" type="search" value={term} placeholder="Search tests" onChange={(event) => setTerm(event.target.value)} />
          <ul className="mt-2 max-h-60 overflow-y-auto rounded-lg border border-slate-200">
            {searchIn(tests, term, (test) => [test.name]).map((test) => (
              <li key={test.id} className="border-b border-slate-100 last:border-0">
                <label className="flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm hover:bg-slate-50">
                  <input
                    type="checkbox"
                    className="h-4 w-4 rounded border-slate-300 text-brand-600"
                    checked={values.testIds.includes(test.id)}
                    onChange={(event) => setValues({ ...values, testIds: event.target.checked ? [...values.testIds, test.id] : values.testIds.filter((id) => id !== test.id) })}
                  />
                  <span className="min-w-0 flex-1 text-slate-900">
                    {test.name}
                    {own.includes(test) ? <span className="text-xs text-amber-700"> · switched off</span> : null}
                  </span>
                  <span className="tabular-nums text-slate-500">{formatTaka(test.price)}</span>
                </label>
              </li>
            ))}
            {tests.length === 0 ? <li className="px-3 py-4 text-sm text-slate-500">Add tests first.</li> : null}
          </ul>
        </Field>
        <span className="flex items-center gap-2.5 text-sm text-slate-700">
          <Switch label="We sell this package now" checked={values.isActive} onChange={(isActive) => setValues({ ...values, isActive })} />
          We sell this package now
        </span>
      </FormModal>
    </>
  );
}
