import { Head, router } from "@inertiajs/react";
import Link from "next/link";
import { useState, useTransition, type FormEvent } from "react";
import { toast } from "sonner";
import { saveHospital, type HospitalValues } from "@/actions/admin";
import { RichTextEditor } from "@/components/forms/rich-text-editor";
import { PageHeader } from "@/components/layout/page-header";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardBody } from "@/components/ui/card";
import { Field, Input, Select, Textarea } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { camel } from "@/lib/api/client";
import { textLength } from "@/lib/utils";
import type { ActionResult } from "@/types/api";
import type { AdminHospitalForm, AreaOption } from "@/types/admin";

interface Props {
  hospital: unknown;
  areas: AreaOption[];
}

function initial(hospital: AdminHospitalForm | null): HospitalValues {
  return {
    name: hospital?.name ?? "",
    nameBn: hospital?.nameBn ?? "",
    ownership: hospital?.ownership ?? "Private",
    area: hospital?.area ?? "",
    phone: hospital?.phone ?? "",
    emergencyPhone: hospital?.emergencyPhone ?? "",
    website: hospital?.website ?? "",
    established: hospital?.established ? String(hospital.established) : "",
    beds: hospital?.beds ? String(hospital.beds) : "",
    address: hospital?.address ?? "",
    about: hospital?.about ?? "",
    aboutBn: hospital?.aboutBn ?? "",
    departments: hospital?.departments ?? "",
    featured: hospital?.featured ?? false,
  };
}

export default function AdminHospitalForm({ hospital: raw, areas }: Props) {
  const hospital = raw ? camel<AdminHospitalForm>(raw) : null;
  const [values, setValues] = useState(() => initial(hospital));
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  function set<K extends keyof HospitalValues>(key: K, value: HospitalValues[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const response = await saveHospital(hospital?.id ?? null, values);
      setResult(response);

      if (response.ok) {
        toast.success(response.message);
        router.visit("/admin/hospitals");
      } else {
        toast.error(Object.values(response.fieldErrors)[0] ?? response.message);
      }
    });
  }

  return (
    <>
      <Head title={`${hospital ? "Edit hospital" : "Add hospital"} · Admin`} />
      <PageHeader title={hospital ? `Edit ${hospital.name}` : "Add hospital"} />
      <Card className="max-w-3xl">
        <CardBody>
          <form onSubmit={handleSubmit} noValidate className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Name" htmlFor="h-name" error={errors.name}>
                <Input id="h-name" value={values.name} onChange={(event) => set("name", event.target.value)} aria-invalid={Boolean(errors.name)} />
              </Field>
              <Field label="Name (বাংলা)" htmlFor="h-name-bn" error={errors.nameBn}>
                <Input id="h-name-bn" value={values.nameBn} onChange={(event) => set("nameBn", event.target.value)} />
              </Field>
              <Field label="Ownership" htmlFor="h-ownership" error={errors.ownership}>
                <Select id="h-ownership" value={values.ownership} onChange={(event) => set("ownership", event.target.value)}>
                  <option value="Private">Private</option>
                  <option value="Government">Government</option>
                </Select>
              </Field>
              <Field label="Area" htmlFor="h-area" error={errors.area}>
                <Select id="h-area" value={values.area} onChange={(event) => set("area", event.target.value)} searchable aria-invalid={Boolean(errors.area)}>
                  <option value="">Select area</option>
                  {areas.map((area) => (
                    <option key={area.slug} value={area.slug}>
                      {area.label}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Phone" htmlFor="h-phone" error={errors.phone}>
                <Input id="h-phone" value={values.phone} onChange={(event) => set("phone", event.target.value)} aria-invalid={Boolean(errors.phone)} />
              </Field>
              <Field label="Emergency phone" htmlFor="h-emergency" error={errors.emergencyPhone}>
                <Input id="h-emergency" value={values.emergencyPhone} onChange={(event) => set("emergencyPhone", event.target.value)} />
              </Field>
              <Field label="Website" htmlFor="h-website" error={errors.website}>
                <Input id="h-website" type="url" value={values.website} onChange={(event) => set("website", event.target.value)} aria-invalid={Boolean(errors.website)} />
              </Field>
              <Field label="Established (year)" htmlFor="h-established" error={errors.established}>
                <Input id="h-established" type="number" value={values.established} onChange={(event) => set("established", event.target.value)} />
              </Field>
              <Field label="Beds" htmlFor="h-beds" error={errors.beds}>
                <Input id="h-beds" type="number" value={values.beds} onChange={(event) => set("beds", event.target.value)} />
              </Field>
            </div>
            <Field label="Address" htmlFor="h-address" error={errors.address}>
              <Input id="h-address" value={values.address} onChange={(event) => set("address", event.target.value)} aria-invalid={Boolean(errors.address)} />
            </Field>
            <Field label="About" htmlFor="h-about" error={errors.about} hint={`${textLength(values.about)}/2000 characters`}>
              <RichTextEditor id="h-about" label="About" compact value={values.about} onChange={(about) => set("about", about)} invalid={Boolean(errors.about)} />
            </Field>
            <Field label="About (বাংলা)" htmlFor="h-about-bn" error={errors.aboutBn} hint={`${textLength(values.aboutBn)}/2000 characters`}>
              <RichTextEditor id="h-about-bn" label="About in Bangla" lang="bn" compact value={values.aboutBn} onChange={(aboutBn) => set("aboutBn", aboutBn)} invalid={Boolean(errors.aboutBn)} />
            </Field>
            <Field label="Departments (comma or line separated)" htmlFor="h-departments" error={errors.departments}>
              <Textarea id="h-departments" rows={3} value={values.departments} onChange={(event) => set("departments", event.target.value)} aria-invalid={Boolean(errors.departments)} />
            </Field>
            <div className="flex items-center gap-3">
              <Switch id="h-featured" checked={values.featured} onChange={(on) => set("featured", on)} label="Featured on the home page" />
              <label htmlFor="h-featured" className="text-sm text-slate-700">
                Featured on the home page
              </label>
            </div>
            <div className="flex justify-end gap-2">
              <Link href="/admin/hospitals" className={buttonStyles({ variant: "secondary" })}>
                Cancel
              </Link>
              <Button type="submit" disabled={isPending}>
                Save
              </Button>
            </div>
          </form>
        </CardBody>
      </Card>
    </>
  );
}
