import { Head, router } from "@inertiajs/react";
import Link from "next/link";
import { useState, useTransition, type FormEvent } from "react";
import { toast } from "sonner";
import { createOrganization, type OrganizationValues } from "@/actions/admin";
import { PageHeader } from "@/components/layout/page-header";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import type { ActionResult } from "@/types/api";

interface Props {
  types: { value: string; label: string }[];
}

const empty: OrganizationValues = {
  type: "hospital",
  name: "",
  nameBn: "",
  phone: "",
  email: "",
  address: "",
  tradeLicenseNo: "",
  dgdaLicenseNo: "",
  ownerName: "",
  ownerEmail: "",
  ownerPhone: "",
  verified: true,
};

export default function AdminOrganizationForm({ types }: Props) {
  const [values, setValues] = useState(empty);
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  function set<K extends keyof OrganizationValues>(key: K, value: OrganizationValues[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const response = await createOrganization(values);
      setResult(response);

      if (response.ok) {
        toast.success(response.message);
        router.visit(routes.adminOrganizations);
      } else {
        toast.error(Object.values(response.fieldErrors)[0] ?? response.message);
      }
    });
  }

  return (
    <>
      <Head title="Add organization · Admin" />
      <PageHeader title="Add organization" />
      <form onSubmit={handleSubmit} noValidate className="max-w-3xl space-y-4">
        <Card>
          <CardHeader title="Organization" />
          <CardBody className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Type" htmlFor="o-type" error={errors.type}>
                <Select id="o-type" value={values.type} onChange={(event) => set("type", event.target.value)}>
                  {types.map((type) => (
                    <option key={type.value} value={type.value}>
                      {type.label}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Name" htmlFor="o-name" error={errors.name}>
                <Input id="o-name" value={values.name} onChange={(event) => set("name", event.target.value)} aria-invalid={Boolean(errors.name)} />
              </Field>
              <Field label="Name (বাংলা)" htmlFor="o-name-bn" error={errors.nameBn}>
                <Input id="o-name-bn" value={values.nameBn} onChange={(event) => set("nameBn", event.target.value)} />
              </Field>
              <Field label="Phone" htmlFor="o-phone" error={errors.phone}>
                <Input id="o-phone" value={values.phone} onChange={(event) => set("phone", event.target.value)} aria-invalid={Boolean(errors.phone)} />
              </Field>
              <Field label="Email" htmlFor="o-email" error={errors.email}>
                <Input id="o-email" type="email" value={values.email} onChange={(event) => set("email", event.target.value)} aria-invalid={Boolean(errors.email)} />
              </Field>
              <Field label="Trade licence no." htmlFor="o-trade" error={errors.tradeLicenseNo}>
                <Input id="o-trade" value={values.tradeLicenseNo} onChange={(event) => set("tradeLicenseNo", event.target.value)} />
              </Field>
              {["pharma", "pharmacy"].includes(values.type) ? (
                <Field label="DGDA licence no." htmlFor="o-dgda" error={errors.dgdaLicenseNo}>
                  <Input id="o-dgda" value={values.dgdaLicenseNo} onChange={(event) => set("dgdaLicenseNo", event.target.value)} />
                </Field>
              ) : null}
            </div>
            <Field label="Address" htmlFor="o-address" error={errors.address}>
              <Input id="o-address" value={values.address} onChange={(event) => set("address", event.target.value)} />
            </Field>
            <div className="flex items-center gap-3">
              <Switch id="o-verified" checked={values.verified} onChange={(on) => set("verified", on)} label="Documents checked, activate now" />
              <label htmlFor="o-verified" className="text-sm text-slate-700">
                Documents checked, activate now
              </label>
            </div>
          </CardBody>
        </Card>
        <Card>
          <CardHeader title="Owner login" description="Docora creates this account and sends an SMS. The owner sets their own password." />
          <CardBody>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Full name" htmlFor="o-owner-name" error={errors.ownerName}>
                <Input id="o-owner-name" value={values.ownerName} onChange={(event) => set("ownerName", event.target.value)} aria-invalid={Boolean(errors.ownerName)} />
              </Field>
              <Field label="Phone" htmlFor="o-owner-phone" error={errors.ownerPhone}>
                <Input id="o-owner-phone" value={values.ownerPhone} onChange={(event) => set("ownerPhone", event.target.value)} aria-invalid={Boolean(errors.ownerPhone)} />
              </Field>
              <Field label="Email" htmlFor="o-owner-email" error={errors.ownerEmail}>
                <Input id="o-owner-email" type="email" value={values.ownerEmail} onChange={(event) => set("ownerEmail", event.target.value)} aria-invalid={Boolean(errors.ownerEmail)} />
              </Field>
            </div>
          </CardBody>
        </Card>
        <div className="flex justify-end gap-2">
          <Link href={routes.adminOrganizations} className={buttonStyles({ variant: "secondary" })}>
            Cancel
          </Link>
          <Button type="submit" disabled={isPending}>
            Create organization
          </Button>
        </div>
      </form>
    </>
  );
}
