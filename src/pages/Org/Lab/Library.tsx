import { Head, router } from "@inertiajs/react";
import { useState, useTransition } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/page-header";
import { panelClass, smallInput } from "@/components/org/pathology-ui";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/field";
import { routes } from "@/config/site";
import { adoptTests } from "@/lib/lab";
import { searchIn } from "@/lib/search";

interface Entry {
  key: string;
  name: string;
  department: string;
  sample: string | null;
  parameters: string[];
  price: number | null;
  state: "new" | "bare" | "have";
}

export default function OrgLabLibrary({ library }: { library: Entry[] }) {
  const [prices, setPrices] = useState<Record<string, string>>({});
  const [term, setTerm] = useState("");
  const [isPending, startTransition] = useTransition();
  const chosen = library.filter((entry) => entry.key in prices);
  const unpriced = chosen.filter((entry) => prices[entry.key].trim() === "");
  const shown = searchIn(library, term, (entry) => [entry.name, entry.department]);
  const departments = [...new Set(shown.map((entry) => entry.department))];

  function toggle(entry: Entry, isOn: boolean) {
    setPrices((current) => {
      const { [entry.key]: _, ...rest } = current;
      return isOn ? { ...rest, [entry.key]: entry.price === null ? "" : String(entry.price) } : rest;
    });
  }

  function add() {
    if (unpriced.length > 0) {
      toast.error(`Write a price for ${unpriced[0].name}.`);
      return;
    }
    startTransition(async () => {
      const result = await adoptTests(chosen.map((entry) => ({ key: entry.key, price: Number(prices[entry.key]) })));
      if (!result.ok) {
        toast.error(Object.values(result.fieldErrors)[0] ?? result.message);
        return;
      }
      toast.success(result.message);
      router.visit(routes.orgLabTests);
    });
  }

  return (
    <>
      <Head title="Common tests · Docora" />
      <PageHeader title="Common tests" crumbs={["Lab", "Tests and prices", "Common tests"]} />
      <p className="mb-5 max-w-3xl text-sm text-slate-600">Pick the tests you do and write your prices. Result lines and normal ranges come with them. Have your pathologist check the ranges before you use them.</p>
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <Input type="search" value={term} placeholder="Search tests" aria-label="Search tests" onChange={(event) => setTerm(event.target.value)} className="max-w-xs" />
        <Button disabled={isPending || chosen.length === 0} onClick={add}>
          {chosen.length === 0 ? "Add tests" : `Add ${chosen.length} ${chosen.length === 1 ? "test" : "tests"}`}
        </Button>
      </div>
      <div className="space-y-6">
        {departments.map((department) => (
          <section key={department} className={panelClass}>
            <h2 className="mb-2 font-semibold text-slate-900">{department}</h2>
            <ul className="divide-y divide-slate-100">
              {shown
                .filter((entry) => entry.department === department)
                .map((entry) => {
                  const isOn = entry.key in prices;
                  return (
                    <li key={entry.key} className="flex min-h-14 flex-wrap items-center gap-x-4 gap-y-2 py-2.5">
                      <label className="flex min-w-0 flex-1 cursor-pointer items-start gap-3">
                        <input type="checkbox" className="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600" checked={isOn} disabled={entry.state === "have"} onChange={(event) => toggle(entry, event.target.checked)} />
                        <span className="min-w-0">
                          <span className="block text-sm font-medium text-slate-900">{entry.name}</span>
                          <span className="block truncate text-xs text-slate-500">{[entry.sample, entry.parameters.length > 0 ? entry.parameters.join(", ") : "Report in words"].filter(Boolean).join(" · ")}</span>
                        </span>
                      </label>
                      {entry.state === "have" ? <Badge tone="success">In your list</Badge> : null}
                      {entry.state === "bare" && !isOn ? <Badge tone="brand">In your list without result lines</Badge> : null}
                      {isOn ? <input type="number" min={0} step="any" inputMode="decimal" placeholder="Price" aria-label={`Price of ${entry.name}`} value={prices[entry.key]} onChange={(event) => setPrices({ ...prices, [entry.key]: event.target.value })} className={`${smallInput} w-28 text-right`} /> : null}
                    </li>
                  );
                })}
            </ul>
          </section>
        ))}
        {shown.length === 0 ? <p className="py-10 text-center text-sm text-slate-500">No test with this name.</p> : null}
      </div>
    </>
  );
}
