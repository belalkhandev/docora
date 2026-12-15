import { Head } from "@inertiajs/react";
import { Plus, Trash2 } from "lucide-react";
import { useState, useTransition } from "react";
import { saveOrgPricing } from "@/actions/admin";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Input } from "@/components/ui/field";
import { toastAction } from "@/lib/toast";

interface Props {
  tiers: Record<string, { min_seats: number; price_per_seat: number }[]>;
  products: { value: string; label: string }[];
}

type Tier = { minSeats: number; pricePerSeat: number };

const help: Record<string, string> = {
  seat_appointments: "Per seat, per month.",
  seat_prescriptions: "Per seat, per month. Includes appointments.",
  profile_fee_cover: "Per seat, once, when an organization also pays its doctors' profile fee.",
};

export default function AdminOrgPricing({ tiers: initial, products }: Props) {
  const [tiers, setTiers] = useState<Record<string, Tier[]>>(() =>
    Object.fromEntries(products.map((product) => [product.value, (initial[product.value] ?? []).map((row) => ({ minSeats: row.min_seats, pricePerSeat: row.price_per_seat }))])),
  );
  const [isPending, startTransition] = useTransition();

  function update(product: string, index: number, values: Partial<Tier>) {
    setTiers((current) => ({ ...current, [product]: current[product].map((row, position) => (position === index ? { ...row, ...values } : row)) }));
  }

  function save() {
    startTransition(async () => {
      await toastAction(saveOrgPricing(tiers), "Saving…");
    });
  }

  return (
    <>
      <Head title="Organization seat prices · Admin" />
      <PageHeader
        title="Organization seat prices"
        lead="Volume tiers: each price applies from its minimum number of seats. Running billing campaigns for the matching doctor product also discount these."
        actions={
          <Button size="sm" disabled={isPending} onClick={save}>
            Save prices
          </Button>
        }
      />
      <div className="grid gap-4 lg:grid-cols-3">
        {products.map((product) => (
          <Card key={product.value}>
            <CardHeader title={product.label} description={help[product.value]} />
            <CardBody className="space-y-2">
              <div className="grid grid-cols-[1fr_1fr_auto] gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <span>From seats</span>
                <span>Price (৳)</span>
                <span className="w-9" />
              </div>
              {tiers[product.value].map((row, index) => (
                <div key={index} className="grid grid-cols-[1fr_1fr_auto] items-center gap-2">
                  <Input
                    type="number"
                    min={1}
                    aria-label="From seats"
                    value={row.minSeats}
                    disabled={index === 0}
                    onChange={(event) => update(product.value, index, { minSeats: Number(event.target.value) })}
                  />
                  <Input type="number" min={0} step="0.01" aria-label="Price per seat" value={row.pricePerSeat} onChange={(event) => update(product.value, index, { pricePerSeat: Number(event.target.value) })} />
                  <Button
                    size="icon"
                    variant="ghost"
                    aria-label="Remove tier"
                    disabled={index === 0}
                    onClick={() => setTiers((current) => ({ ...current, [product.value]: current[product.value].filter((_, position) => position !== index) }))}
                  >
                    <Trash2 className="h-4 w-4" />
                  </Button>
                </div>
              ))}
              <Button
                size="sm"
                variant="ghost"
                onClick={() =>
                  setTiers((current) => {
                    const rows = current[product.value];
                    const last = rows[rows.length - 1];
                    return { ...current, [product.value]: [...rows, { minSeats: (last?.minSeats ?? 1) * 10, pricePerSeat: last?.pricePerSeat ?? 0 }] };
                  })
                }
              >
                <Plus className="h-4 w-4" />
                Add tier
              </Button>
            </CardBody>
          </Card>
        ))}
      </div>
    </>
  );
}
