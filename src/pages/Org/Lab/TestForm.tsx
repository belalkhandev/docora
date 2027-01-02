import { Head, Link, router } from "@inertiajs/react";
import { ArrowDown, ArrowUp, Plus, Trash2 } from "lucide-react";
import { useState, useTransition } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/page-header";
import { panelClass, smallInput } from "@/components/org/pathology-ui";
import { Button, buttonStyles } from "@/components/ui/button";
import { Field, Input, Select, Textarea } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { formatTaka } from "@/lib/billing";
import { saveFullTest, type Option } from "@/lib/lab";

interface Parameter {
  id: number | null;
  section: string | null;
  name: string;
  kind: "number" | "choice" | "text";
  unit: string | null;
  low: number | null;
  high: number | null;
  femaleLow: number | null;
  femaleHigh: number | null;
  choices: string[];
  normalText: string | null;
  reference: string | null;
}

interface SavedTest {
  id: number;
  name: string;
  price: number;
  isActive: boolean;
  code: string | null;
  department: string | null;
  sample: string | null;
  room: string | null;
  reportHours: number | null;
  reportKind: string;
  findingsTemplate: string | null;
  note: string | null;
  accessoryIds: number[];
  parameters: Parameter[];
}

interface Props {
  test: unknown;
  departments: Option[];
  reportKinds: Option[];
  resultKinds: Option[];
  accessories: { id: number; name: string; price: number }[];
}

type Line = Record<"section" | "name" | "unit" | "low" | "high" | "femaleLow" | "femaleHigh" | "choices" | "normalText" | "reference", string> & { key: number; id: number | null; kind: Parameter["kind"] };

const text = (value: string | number | null) => (value === null ? "" : String(value));
const emptyLine = { id: null, section: "", name: "", kind: "number" as const, unit: "", low: "", high: "", femaleLow: "", femaleHigh: "", choices: "", normalText: "", reference: "" };
const toLine = (parameter: Parameter, key: number): Line => ({
  key,
  id: parameter.id,
  kind: parameter.kind,
  name: parameter.name,
  section: text(parameter.section),
  unit: text(parameter.unit),
  low: text(parameter.low),
  high: text(parameter.high),
  femaleLow: text(parameter.femaleLow),
  femaleHigh: text(parameter.femaleHigh),
  choices: parameter.choices.join(", "),
  normalText: text(parameter.normalText),
  reference: text(parameter.reference),
});

const orNull = (value: string) => value.trim() || null;

export default function OrgLabTestForm({ test: rawTest, departments, reportKinds, resultKinds, accessories }: Props) {
  const test = camel<SavedTest | null>(rawTest);
  const [values, setValues] = useState({
    name: test?.name ?? "",
    price: text(test?.price ?? null),
    isActive: test?.isActive ?? true,
    code: text(test?.code ?? null),
    department: text(test?.department ?? null),
    sample: text(test?.sample ?? null),
    room: text(test?.room ?? null),
    reportHours: text(test?.reportHours ?? null),
    reportKind: test?.reportKind ?? "values",
    findingsTemplate: text(test?.findingsTemplate ?? null),
    note: text(test?.note ?? null),
    accessoryIds: test?.accessoryIds ?? [],
  });
  const [lines, setLines] = useState<Line[]>(test && test.parameters.length > 0 ? test.parameters.map(toLine) : [{ ...emptyLine, key: 0 }]);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();
  const title = test ? test.name : "Add test";
  const set = (changes: Partial<typeof values>) => setValues((current) => ({ ...current, ...changes }));
  const change = (key: number, changes: Partial<Line>) => setLines((current) => current.map((line) => (line.key === key ? { ...line, ...changes } : line)));

  function move(index: number, by: 1 | -1) {
    setLines((current) => {
      const next = [...current];
      [next[index], next[index + by]] = [next[index + by], next[index]];
      return next;
    });
  }

  const add = () => setLines((current) => [...current, { ...emptyLine, section: current.at(-1)?.section ?? "", key: Math.max(0, ...current.map((line) => line.key)) + 1 }]);

  function save() {
    startTransition(async () => {
      const result = await saveFullTest(test?.id ?? null, {
        name: values.name,
        price: values.price,
        isActive: values.isActive,
        code: orNull(values.code),
        department: orNull(values.department),
        sample: orNull(values.sample),
        room: orNull(values.room),
        reportHours: orNull(values.reportHours),
        reportKind: values.reportKind,
        findingsTemplate: values.reportKind === "text" ? orNull(values.findingsTemplate) : null,
        note: orNull(values.note),
        accessoryIds: values.accessoryIds,
        parameters:
          values.reportKind === "values"
            ? lines.map((line) => ({
                id: line.id,
                section: orNull(line.section),
                name: line.name,
                kind: line.kind,
                unit: orNull(line.unit),
                low: orNull(line.low),
                high: orNull(line.high),
                femaleLow: orNull(line.femaleLow),
                femaleHigh: orNull(line.femaleHigh),
                choices: line.choices
                  .split(",")
                  .map((choice) => choice.trim())
                  .filter(Boolean),
                normalText: orNull(line.normalText),
                reference: orNull(line.reference),
              }))
            : [],
      });
      if (result.ok) {
        toast.success(result.message);
        router.visit(routes.orgLabTests);
        return;
      }
      setErrors(result.fieldErrors);
      toast.error(Object.values(result.fieldErrors)[0] ?? result.message);
    });
  }

  const input = (line: Line, field: keyof typeof emptyLine & string, label: string, width: string, isNumber = false) => (
    <label className={`block ${width}`}>
      <span className="mb-1 block text-xs font-medium text-slate-600">{label}</span>
      <input
        type={isNumber ? "number" : "text"}
        step={isNumber ? "any" : undefined}
        value={line[field as "name"]}
        aria-invalid={Boolean(errors[`parameters.${lines.indexOf(line)}.${field}`])}
        onChange={(event) => change(line.key, { [field]: event.target.value })}
        className={`${smallInput} w-full`}
      />
    </label>
  );

  return (
    <>
      <Head title={`${title} · Docora`} />
      <PageHeader title={title} crumbs={["Lab", "Tests and prices", title]} />
      <div className="max-w-5xl space-y-6">
        <section className={panelClass}>
          <div className="mb-4 flex items-center justify-between gap-3">
            <h2 className="font-semibold text-slate-900">Test</h2>
            <span className="flex items-center gap-2 text-sm text-slate-700">
              We offer this test now
              <Switch label="We offer this test now" checked={values.isActive} onChange={(isActive) => set({ isActive })} />
            </span>
          </div>
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Field label="Test name" htmlFor="t-name" error={errors.name} className="sm:col-span-2">
              <Input id="t-name" value={values.name} aria-invalid={Boolean(errors.name)} onChange={(event) => set({ name: event.target.value })} />
            </Field>
            <Field label="Price (taka)" htmlFor="t-price" error={errors.price}>
              <Input id="t-price" type="number" min={0} step="any" inputMode="decimal" value={values.price} aria-invalid={Boolean(errors.price)} onChange={(event) => set({ price: event.target.value })} />
            </Field>
            <Field label="Code (optional)" htmlFor="t-code" error={errors.code}>
              <Input id="t-code" value={values.code} onChange={(event) => set({ code: event.target.value })} />
            </Field>
            <Field label="Department" htmlFor="t-department" error={errors.department}>
              <Select id="t-department" value={values.department} onChange={(event) => set({ department: event.target.value })}>
                <option value="">Not given</option>
                {departments.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Sample" htmlFor="t-sample" error={errors.sample}>
              <Input id="t-sample" value={values.sample} placeholder="Serum" onChange={(event) => set({ sample: event.target.value })} />
            </Field>
            <Field label="Room (optional)" htmlFor="t-room" error={errors.room}>
              <Input id="t-room" value={values.room} onChange={(event) => set({ room: event.target.value })} />
            </Field>
            <Field label="Report takes (hours)" htmlFor="t-hours" error={errors.reportHours}>
              <Input id="t-hours" type="number" min={1} value={values.reportHours} placeholder="24" onChange={(event) => set({ reportHours: event.target.value })} />
            </Field>
          </div>
          {accessories.length > 0 ? (
            <div className="mt-5">
              <p className="mb-2 text-sm font-medium text-slate-700">Accessories added to the bill with this test</p>
              <div className="flex flex-wrap gap-2">
                {accessories.map((item) => (
                  <label key={item.id} className="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <input
                      type="checkbox"
                      className="h-4 w-4 rounded border-slate-300 text-brand-600"
                      checked={values.accessoryIds.includes(item.id)}
                      onChange={(event) => set({ accessoryIds: event.target.checked ? [...values.accessoryIds, item.id] : values.accessoryIds.filter((id) => id !== item.id) })}
                    />
                    {item.name} · {formatTaka(item.price)}
                  </label>
                ))}
              </div>
            </div>
          ) : null}
        </section>

        <section className={panelClass}>
          <h2 className="mb-4 font-semibold text-slate-900">Report</h2>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="How the report is made" htmlFor="t-kind" error={errors.reportKind}>
              <Select id="t-kind" value={values.reportKind} onChange={(event) => set({ reportKind: event.target.value })}>
                {reportKinds.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Note printed under every report (optional)" htmlFor="t-note" error={errors.note}>
              <Textarea id="t-note" rows={1} value={values.note} onChange={(event) => set({ note: event.target.value })} />
            </Field>
          </div>

          {values.reportKind === "text" ? (
            <Field label="Text to start from" htmlFor="t-template" error={errors.findingsTemplate} hint="The lab changes it for each patient." className="mt-4">
              <Textarea id="t-template" rows={8} value={values.findingsTemplate} onChange={(event) => set({ findingsTemplate: event.target.value })} />
            </Field>
          ) : null}

          {values.reportKind === "values" ? (
            <div className="mt-6 space-y-3">
              <h3 className="text-sm font-semibold text-slate-900">Result lines</h3>
              {errors.parameters ? <p className="text-sm text-rose-600">{errors.parameters}</p> : null}
              {lines.map((line, index) => {
                const problems = Object.entries(errors).filter(([key]) => key.startsWith(`parameters.${index}.`));
                return (
                  <div key={line.key} className="rounded-xl border border-slate-200 p-4">
                    <div className="flex items-end gap-3">
                      <div className="flex min-w-0 flex-1 flex-wrap gap-3">
                        {input(line, "name", "Name", "min-w-40 flex-1")}
                        <label className="block w-36">
                          <span className="mb-1 block text-xs font-medium text-slate-600">Result is</span>
                          <select value={line.kind} onChange={(event) => change(line.key, { kind: event.target.value as Line["kind"] })} className={`${smallInput} w-full`}>
                            {resultKinds.map((item) => (
                              <option key={item.value} value={item.value}>
                                {item.label}
                              </option>
                            ))}
                          </select>
                        </label>
                        {input(line, "unit", "Unit", "w-28")}
                        {input(line, "section", "Heading (optional)", "w-44")}
                      </div>
                      <div className="flex shrink-0">
                        <Button size="icon" variant="ghost" title="Move up" aria-label={`Move ${line.name || "line"} up`} disabled={index === 0} onClick={() => move(index, -1)}>
                          <ArrowUp className="h-4 w-4" />
                        </Button>
                        <Button size="icon" variant="ghost" title="Move down" aria-label={`Move ${line.name || "line"} down`} disabled={index === lines.length - 1} onClick={() => move(index, 1)}>
                          <ArrowDown className="h-4 w-4" />
                        </Button>
                        <Button size="icon" variant="danger" title="Remove" aria-label={`Remove ${line.name || "line"}`} onClick={() => setLines(lines.filter((item) => item.key !== line.key))}>
                          <Trash2 className="h-4 w-4" />
                        </Button>
                      </div>
                    </div>
                    <div className="mt-3 flex flex-wrap gap-3">
                      {line.kind === "number" ? (
                        <>
                          {input(line, "low", "Normal from", "w-28", true)}
                          {input(line, "high", "Normal to", "w-28", true)}
                          {input(line, "femaleLow", "Women from", "w-28", true)}
                          {input(line, "femaleHigh", "Women to", "w-28", true)}
                        </>
                      ) : null}
                      {line.kind === "choice" ? input(line, "choices", "Choices, with commas between", "min-w-64 flex-1") : null}
                      {line.kind === "number" ? null : input(line, "normalText", "Normal result", "w-40")}
                      {input(line, "reference", "Range in words (optional)", "min-w-48 flex-1")}
                    </div>
                    {problems.map(([key, problem]) => (
                      <p key={key} className="mt-2 text-xs text-rose-600">
                        {problem}
                      </p>
                    ))}
                  </div>
                );
              })}
              <Button variant="secondary" size="sm" onClick={add}>
                <Plus className="h-3.5 w-3.5" />
                Add result line
              </Button>
              <p className="text-xs text-slate-500">Leave the women fields empty when the range is the same for everybody. Ranges are for adults: the lab can change the range on a report, for example for a child.</p>
            </div>
          ) : null}
        </section>
        <div className="flex justify-end gap-2">
          <Link href={routes.orgLabTests} className={buttonStyles({ variant: "secondary" })}>
            Cancel
          </Link>
          <Button disabled={isPending} onClick={save}>
            Save test
          </Button>
        </div>
      </div>
    </>
  );
}
