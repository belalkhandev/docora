import { Head } from "@inertiajs/react";
import { useState, useTransition, type FormEvent } from "react";
import { saveLetterhead, saveOrgSettings, type LetterheadValues, type OrgSettingsValues } from "@/actions/org";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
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
  letterhead: LetterheadValues | null;
  hasLogo: boolean;
}

export default function OrgSettings({ organization, letterhead: initialLetterhead, hasLogo }: Props) {
  const [letterhead, setLetterhead] = useState<LetterheadValues | null>(initialLetterhead);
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

      {letterhead ? (
        <Card className="mt-6 max-w-3xl">
          <CardHeader
            title="Prescription letterhead"
            description="Member doctors can choose to print prescriptions from their chambers here on your letterhead. Each doctor decides per chamber."
            action={<Switch label="Offer the letterhead" checked={letterhead.enabled} onChange={(on) => setLetterhead({ ...letterhead, enabled: on })} />}
          />
          <CardBody className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Name on the letterhead" htmlFor="l-name" hint="Your organization name if empty.">
                <Input id="l-name" value={letterhead.name} onChange={(event) => setLetterhead({ ...letterhead, name: event.target.value })} />
              </Field>
              <Field label="Second line" htmlFor="l-sub" hint="e.g. A unit of Green Life Group">
                <Input id="l-sub" value={letterhead.subtitle} onChange={(event) => setLetterhead({ ...letterhead, subtitle: event.target.value })} />
              </Field>
              <Field label="Address" htmlFor="l-address" hint="Your address if empty." className="sm:col-span-2">
                <Input id="l-address" value={letterhead.address} onChange={(event) => setLetterhead({ ...letterhead, address: event.target.value })} />
              </Field>
              <Field label="Phone" htmlFor="l-phone">
                <Input id="l-phone" value={letterhead.phone} onChange={(event) => setLetterhead({ ...letterhead, phone: event.target.value })} />
              </Field>
              <Field label="Email" htmlFor="l-email">
                <Input id="l-email" type="email" value={letterhead.email} onChange={(event) => setLetterhead({ ...letterhead, email: event.target.value })} />
              </Field>
            </div>
            <div className="flex items-center gap-3">
              <Switch id="l-logo" label="Show the logo" checked={letterhead.show_logo} onChange={(on) => setLetterhead({ ...letterhead, show_logo: on })} />
              <label htmlFor="l-logo" className="text-sm text-slate-700">
                Show the logo{hasLogo ? "" : " (upload one on the Public page)"}
              </label>
            </div>
            <div className="flex justify-end">
              <Button
                disabled={isPending}
                onClick={() =>
                  startTransition(async () => {
                    await toastAction(saveLetterhead(letterhead), "Saving…");
                  })
                }
              >
                Save letterhead
              </Button>
            </div>
          </CardBody>
        </Card>
      ) : null}
    </>
  );
}
