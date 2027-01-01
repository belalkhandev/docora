import { Head } from "@inertiajs/react";
import { Pencil, Plus } from "lucide-react";
import { useState, useTransition } from "react";
import { cell, DataTable } from "@/components/admin/data-table";
import { PageHeader } from "@/components/layout/page-header";
import { LabSetupTabs } from "@/components/org/lab-setup-tabs";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { Switch } from "@/components/ui/switch";
import { camel } from "@/lib/api/client";
import { formatTaka } from "@/lib/billing";
import { saveSetup } from "@/lib/lab";
import { toastAction } from "@/lib/toast";

interface Accessory {
  id: number;
  name: string;
  price: number;
  isActive: boolean;
}

const blank = { name: "", price: "", isActive: true };

export default function OrgLabAccessories({ accessories: raw }: { accessories: unknown }) {
  const accessories = camel<Accessory[]>(raw);
  const [editing, setEditing] = useState<Accessory | "new" | null>(null);
  const [values, setValues] = useState(blank);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();

  function open(item: Accessory | "new") {
    setValues(item === "new" ? blank : { name: item.name, price: String(item.price), isActive: item.isActive });
    setErrors({});
    setEditing(item);
  }

  function save() {
    startTransition(async () => {
      const result = await toastAction(saveSetup("accessories", editing === "new" || editing === null ? null : editing.id, values), "Saving…");
      if (result.ok) setEditing(null);
      else setErrors(result.fieldErrors);
    });
  }

  return (
    <>
      <Head title="Accessories · Docora" />
      <PageHeader
        title="Accessories"
        crumbs={["Lab", "Accessories"]}
        lead="Tubes, needles and containers. Choose them on a test and they go on the bill with it."
        actions={
          <Button onClick={() => open("new")}>
            <Plus className="h-4 w-4" />
            Add accessory
          </Button>
        }
      />
      <LabSetupTabs />
      <Card>
        <DataTable headers={[{ label: "Accessory" }, { label: "Price", align: "right" }, { label: "Status" }, { label: "", align: "right" }]} minWidth={480} isEmpty={accessories.length === 0} empty="No accessories yet.">
          {accessories.map((item) => (
            <tr key={item.id}>
              <td className={`${cell} font-medium text-slate-900`}>{item.name}</td>
              <td className={`${cell} text-right tabular-nums text-slate-900`}>{formatTaka(item.price)}</td>
              <td className={cell}>{item.isActive ? <Badge tone="success">On</Badge> : <Badge>Off</Badge>}</td>
              <td className={`${cell} text-right`}>
                <Button size="icon" variant="ghost" title="Edit" aria-label={`Edit ${item.name}`} onClick={() => open(item)}>
                  <Pencil className="h-4 w-4" />
                </Button>
              </td>
            </tr>
          ))}
        </DataTable>
      </Card>
      <FormModal open={editing !== null} onClose={() => setEditing(null)} title={editing === "new" ? "Add accessory" : "Edit accessory"} submitLabel="Save" pending={isPending} onSubmit={save} className="max-w-md">
        <Field label="Name" htmlFor="a-name" error={errors.name}>
          <Input id="a-name" value={values.name} placeholder="EDTA tube" onChange={(event) => setValues({ ...values, name: event.target.value })} />
        </Field>
        <Field label="Price (taka)" htmlFor="a-price" error={errors.price}>
          <Input id="a-price" type="number" min={0} step="any" inputMode="decimal" value={values.price} onChange={(event) => setValues({ ...values, price: event.target.value })} />
        </Field>
        <span className="flex items-center gap-2.5 text-sm text-slate-700">
          <Switch label="We use this now" checked={values.isActive} onChange={(isActive) => setValues({ ...values, isActive })} />
          We use this now
        </span>
      </FormModal>
    </>
  );
}
