import { Head } from "@inertiajs/react";
import { useState, useTransition, type FormEvent } from "react";
import { deleteSpecialty, saveSpecialty } from "@/actions/admin";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";
import type { AdminSpecialty } from "@/types/admin";

interface Props {
  specialties: unknown;
}

function Row({ specialty }: { specialty: AdminSpecialty }) {
  const [name, setName] = useState(specialty.name);
  const [nameBn, setNameBn] = useState(specialty.nameBn ?? "");
  const [isPending, startTransition] = useTransition();
  const dirty = name !== specialty.name || nameBn !== (specialty.nameBn ?? "");

  function save() {
    startTransition(async () => {
      await toastAction(saveSpecialty(specialty.id, name.trim(), nameBn.trim()), "Saving…");
    });
  }

  function remove() {
    if (!window.confirm(`Delete ${specialty.name}?`)) return;
    startTransition(async () => {
      await toastAction(deleteSpecialty(specialty.id), "Deleting…");
    });
  }

  return (
    <li className="flex flex-wrap items-center gap-2 px-5 py-3 sm:px-6">
      <Input value={name} onChange={(event) => setName(event.target.value)} aria-label={`Name of ${specialty.name}`} className="min-w-40 flex-1" />
      <Input value={nameBn} onChange={(event) => setNameBn(event.target.value)} aria-label={`Bangla name of ${specialty.name}`} className="min-w-40 flex-1" />
      <span className="w-20 text-center text-sm text-slate-500">{specialty.doctorsCount} doctors</span>
      <Button size="sm" variant="secondary" disabled={isPending || !dirty} onClick={save}>
        Save
      </Button>
      <Button size="sm" variant="danger" disabled={isPending} onClick={remove}>
        Delete
      </Button>
    </li>
  );
}

export default function AdminSpecialties({ specialties: raw }: Props) {
  const specialties = camel<AdminSpecialty[]>(raw);
  const [name, setName] = useState("");
  const [nameBn, setNameBn] = useState("");
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};

  function add(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const response = await toastAction(saveSpecialty(null, name.trim(), nameBn.trim()), "Adding…");
      setResult(response);
      if (response.ok) {
        setName("");
        setNameBn("");
      }
    });
  }

  return (
    <>
      <Head title="Specialties · Admin" />
      <PageHeader title="Specialties" />
      <div className="space-y-5">
        <Card>
          <CardHeader title="Add a specialty" />
          <CardBody>
            <form onSubmit={add} className="flex flex-wrap items-start gap-3">
              <Field label="Name" htmlFor="specialty-name" error={errors.name} className="min-w-48 flex-1">
                <Input id="specialty-name" required value={name} onChange={(event) => setName(event.target.value)} maxLength={80} aria-invalid={Boolean(errors.name)} />
              </Field>
              <Field label="Name (বাংলা)" htmlFor="specialty-name-bn" error={errors.nameBn} className="min-w-48 flex-1">
                <Input id="specialty-name-bn" value={nameBn} onChange={(event) => setNameBn(event.target.value)} maxLength={80} />
              </Field>
              <Button type="submit" disabled={isPending} className="mt-[1.65rem]">
                Add
              </Button>
            </form>
          </CardBody>
        </Card>

        <Card>
          <CardHeader title="All specialties" description="Names are shown on the public site. A specialty with doctors cannot be deleted." />
          <ul className="divide-y divide-slate-100">
            {specialties.map((specialty) => (
              <Row key={`${specialty.id}-${specialty.name}-${specialty.nameBn}`} specialty={specialty} />
            ))}
          </ul>
        </Card>
      </div>
    </>
  );
}
