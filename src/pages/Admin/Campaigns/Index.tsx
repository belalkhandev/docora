import { Head } from "@inertiajs/react";
import { Plus } from "lucide-react";
import { useState, useTransition, type FormEvent } from "react";
import { deleteCampaign, saveCampaign, setCampaignActive, type CampaignForm } from "@/actions/admin";
import { PricingTabs } from "@/components/admin/pricing-tabs";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { DateTimePicker } from "@/components/ui/date-time-picker";
import { Field, Input, Select } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { describeDiscount, discountLabels, formatBdt, productLabels, toPickerValue } from "@/lib/admin-pricing";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";
import type { BillingProduct, Campaign, PriceQuote } from "@/types/admin";

interface Props {
  campaigns: unknown;
  quotes: unknown;
}

const products: BillingProduct[] = ["profile", "appointments", "prescriptions"];
const statusTone = { running: "success", scheduled: "brand", ended: "neutral", paused: "warning" } as const;

const emptyForm = (): CampaignForm => ({ name: "", description: "", startsAt: "", endsAt: "", isActive: true, items: [] });

function fromCampaign(campaign: Campaign): CampaignForm {
  return {
    name: campaign.name,
    description: campaign.description ?? "",
    startsAt: toPickerValue(campaign.startsAt),
    endsAt: toPickerValue(campaign.endsAt),
    isActive: campaign.isActive,
    items: campaign.items.map((item) => ({ product: item.product, type: item.type, value: item.value === null ? "" : String(item.value) })),
  };
}

const when = (iso: string) => new Date(iso).toLocaleString("en-GB", { day: "numeric", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" });

function CampaignEditor({ id, initial, onClose }: { id: number | null; initial: CampaignForm; onClose: () => void }) {
  const [form, setForm] = useState(initial);
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};
  const itemError = (index: number, field: string) => errors[`items.${index}.${field}`];

  function setItem(product: BillingProduct, patch: Partial<CampaignForm["items"][number]>) {
    setForm((current) => ({ ...current, items: current.items.map((item) => (item.product === product ? { ...item, ...patch } : item)) }));
  }

  function toggle(product: BillingProduct, on: boolean) {
    setForm((current) => ({
      ...current,
      items: on ? [...current.items, { product, type: "percent", value: "" }] : current.items.filter((item) => item.product !== product),
    }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const outcome = await toastAction(saveCampaign(id, form), "Saving campaign…");
      setResult(outcome);
      if (outcome.ok) onClose();
    });
  }

  return (
    <Card>
      <CardHeader title={id === null ? "New campaign" : "Edit campaign"} description="Give doctors a discount or a free product for a limited period." />
      <CardBody>
        <form onSubmit={handleSubmit} noValidate className="space-y-5">
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Campaign name" htmlFor="campaign-name" error={errors.name}>
              <Input id="campaign-name" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} aria-invalid={Boolean(errors.name)} />
            </Field>
            <Field label="Note (optional)" htmlFor="campaign-note" error={errors.description}>
              <Input id="campaign-note" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} />
            </Field>
            <Field label="Starts" htmlFor="campaign-start" error={errors.startsAt}>
              <DateTimePicker id="campaign-start" mode="datetime" value={form.startsAt || null} onChange={(value) => setForm({ ...form, startsAt: value ?? "" })} invalid={Boolean(errors.startsAt)} />
            </Field>
            <Field label="Ends" htmlFor="campaign-end" error={errors.endsAt}>
              <DateTimePicker id="campaign-end" mode="datetime" value={form.endsAt || null} onChange={(value) => setForm({ ...form, endsAt: value ?? "" })} invalid={Boolean(errors.endsAt)} />
            </Field>
          </div>

          <div className="space-y-3">
            <p className="text-sm font-semibold text-slate-800">What the campaign gives</p>
            {errors.items ? <p className="text-xs text-rose-600">{errors.items}</p> : null}
            {products.map((product) => {
              const index = form.items.findIndex((item) => item.product === product);
              const item = index >= 0 ? form.items[index] : null;

              return (
                <div key={product} className="rounded-md border border-slate-200 p-3">
                  <label className="flex items-center gap-3 text-sm font-medium text-slate-800">
                    <input type="checkbox" checked={item !== null} onChange={(event) => toggle(product, event.target.checked)} className="h-4 w-4 rounded border-slate-300" />
                    {productLabels[product]}
                  </label>
                  {item ? (
                    <div className="mt-3 grid gap-3 sm:grid-cols-2">
                      <Field label="Offer" htmlFor={`item-${product}-type`} error={itemError(index, "type")}>
                        <Select id={`item-${product}-type`} value={item.type} onChange={(event) => setItem(product, { type: event.target.value })}>
                          {Object.entries(discountLabels).map(([value, label]) => (
                            <option key={value} value={value}>
                              {label}
                            </option>
                          ))}
                        </Select>
                      </Field>
                      {item.type !== "free" ? (
                        <Field label={item.type === "percent" ? "Percent off" : "Amount off (BDT)"} htmlFor={`item-${product}-value`} error={itemError(index, "value") ?? itemError(index, "product")}>
                          <Input id={`item-${product}-value`} type="number" min={0} step="0.01" value={item.value} onChange={(event) => setItem(product, { value: event.target.value })} aria-invalid={Boolean(itemError(index, "value"))} />
                        </Field>
                      ) : null}
                    </div>
                  ) : null}
                </div>
              );
            })}
          </div>

          <div className="flex items-center justify-between gap-3">
            <label className="flex items-center gap-3 text-sm text-slate-700">
              <Switch checked={form.isActive} onChange={(checked) => setForm({ ...form, isActive: checked })} label="Campaign is active" />
              Active
            </label>
            <div className="flex gap-2">
              <Button type="button" variant="secondary" onClick={onClose}>
                Cancel
              </Button>
              <Button type="submit" disabled={isPending}>
                {id === null ? "Create campaign" : "Save changes"}
              </Button>
            </div>
          </div>
        </form>
      </CardBody>
    </Card>
  );
}

function CampaignCard({ campaign, onEdit }: { campaign: Campaign; onEdit: () => void }) {
  const [isPending, startTransition] = useTransition();

  function toggle(active: boolean) {
    startTransition(async () => {
      await toastAction(setCampaignActive(campaign.id, active), "Updating…");
    });
  }

  function remove() {
    if (!window.confirm(`Delete “${campaign.name}”?`)) return;
    startTransition(async () => {
      await toastAction(deleteCampaign(campaign.id), "Deleting…");
    });
  }

  return (
    <Card>
      <CardBody className="space-y-3">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <div className="flex flex-wrap items-center gap-2">
              <h3 className="text-base font-semibold text-slate-900">{campaign.name}</h3>
              <Badge tone={statusTone[campaign.status]}>{campaign.status}</Badge>
            </div>
            <p className="mt-1 text-sm text-slate-500">
              {when(campaign.startsAt)} to {when(campaign.endsAt)}
            </p>
            {campaign.description ? <p className="mt-1 text-sm text-slate-600">{campaign.description}</p> : null}
          </div>
          <div className="flex items-center gap-2">
            <Switch checked={campaign.isActive} onChange={toggle} disabled={isPending} label={`Campaign ${campaign.name} is active`} />
            <Button size="sm" variant="secondary" onClick={onEdit}>
              Edit
            </Button>
            <Button size="sm" variant="danger" disabled={isPending} onClick={remove}>
              Delete
            </Button>
          </div>
        </div>
        <ul className="flex flex-wrap gap-2">
          {campaign.items.map((item) => (
            <li key={item.product} className="rounded-md bg-slate-50 px-3 py-1.5 text-sm text-slate-700">
              <span className="font-medium">{productLabels[item.product]}</span>: {describeDiscount(item.type, item.value)}
            </li>
          ))}
        </ul>
      </CardBody>
    </Card>
  );
}

export default function AdminCampaigns({ campaigns: raw, quotes: rawQuotes }: Props) {
  const campaigns = camel<Campaign[]>(raw);
  const quotes = camel<Record<string, PriceQuote>>(rawQuotes);
  const [editing, setEditing] = useState<{ id: number | null; form: CampaignForm } | null>(null);
  const live = products.filter((product) => quotes[product]?.source === "campaign");

  return (
    <>
      <Head title="Campaigns · Admin" />
      <PageHeader
        title="Pricing"
        actions={
          <Button size="sm" onClick={() => setEditing({ id: null, form: emptyForm() })}>
            <Plus className="h-4 w-4" aria-hidden="true" /> New campaign
          </Button>
        }
      />
      <PricingTabs />
      <div className="max-w-3xl space-y-5">
        {live.length > 0 ? (
          <div className="rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Live now:{" "}
            {live.map((product) => `${productLabels[product]} ${quotes[product].isFree ? "free" : formatBdt(quotes[product].final)}`).join(", ")}.
          </div>
        ) : null}

        {editing ? <CampaignEditor key={editing.id ?? "new"} id={editing.id} initial={editing.form} onClose={() => setEditing(null)} /> : null}

        {campaigns.length === 0 && !editing ? (
          <Card>
            <CardBody>
              <p className="text-sm text-slate-600">No campaigns yet. Create one to offer doctors a discount or a free product for a limited time.</p>
            </CardBody>
          </Card>
        ) : null}

        {campaigns.map((campaign) => (
          <CampaignCard key={campaign.id} campaign={campaign} onEdit={() => setEditing({ id: campaign.id, form: fromCampaign(campaign) })} />
        ))}
      </div>
    </>
  );
}
