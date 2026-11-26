import { Head } from "@inertiajs/react";
import { useState, useTransition, type FormEvent } from "react";
import { saveOrgSettings, type OrgSettingsValues } from "@/actions/org";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";
import { toastAction } from "@/lib/toast";

interface Props {
  organization: {
    name: string;
    name_bn: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    type: string;
    trade_license_no: string | null;
    dgda_license_no: string | null;
  };
}

export default function OrgSettings({ organization }: Props) {
  const [values, setValues] = useState<OrgSettingsValues>({
    name: organization.name,
    nameBn: organization.name_bn ?? "",
    phone: organization.phone ?? "",
    email: organization.email ?? "",
    address: organization.address ?? "",
  });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();

  function set<K extends keyof OrgSettingsValues>(key: K, value: OrgSettingsValues[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const result = await toastAction(saveOrgSettings(values), "Saving…");
      setErrors(result.ok ? {} : result.fieldErrors);
    });
  }

  return (
    <>
      <Head title="Settings · Docora" />
      <PageHeader title="Settings" />
      <form onSubmit={handleSubmit} noValidate className="max-w-3xl space-y-4">
        <Card>
          <CardHeader title="Organization details" description="Shown to doctors you invite." />
          <CardBody className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Name" htmlFor="s-name" error={errors.name}>
                <Input id="s-name" value={values.name} onChange={(event) => set("name", event.target.value)} aria-invalid={Boolean(errors.name)} />
              </Field>
              <Field label="Name (বাংলা)" htmlFor="s-name-bn" error={errors.nameBn}>
                <Input id="s-name-bn" value={values.nameBn} onChange={(event) => set("nameBn", event.target.value)} />
              </Field>
              <Field label="Phone" htmlFor="s-phone" error={errors.phone}>
                <Input id="s-phone" value={values.phone} onChange={(event) => set("phone", event.target.value)} aria-invalid={Boolean(errors.phone)} />
              </Field>
              <Field label="Email" htmlFor="s-email" error={errors.email}>
                <Input id="s-email" type="email" value={values.email} onChange={(event) => set("email", event.target.value)} aria-invalid={Boolean(errors.email)} />
              </Field>
            </div>
            <Field label="Address" htmlFor="s-address" error={errors.address}>
              <Input id="s-address" value={values.address} onChange={(event) => set("address", event.target.value)} />
            </Field>
          </CardBody>
        </Card>
        <Card>
          <CardHeader title="Verified details" description="Checked by Docora. Contact support to change them." />
          <CardBody>
            <dl className="grid gap-4 text-sm sm:grid-cols-3">
              <div>
                <dt className="text-slate-500">Type</dt>
                <dd className="mt-0.5 text-slate-900">{organization.type}</dd>
              </div>
              <div>
                <dt className="text-slate-500">Trade licence no.</dt>
                <dd className="mt-0.5 text-slate-900">{organization.trade_license_no || "—"}</dd>
              </div>
              {organization.dgda_license_no ? (
                <div>
                  <dt className="text-slate-500">DGDA licence no.</dt>
                  <dd className="mt-0.5 text-slate-900">{organization.dgda_license_no}</dd>
                </div>
              ) : null}
            </dl>
          </CardBody>
        </Card>
        <div className="flex justify-end">
          <Button type="submit" disabled={isPending}>
            Save
          </Button>
        </div>
      </form>
    </>
  );
}
