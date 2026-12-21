import { Link } from "@inertiajs/react";
import { CornerLeftUp, TriangleAlert } from "lucide-react";
import type { ReactNode } from "react";
import { Avatar } from "@/components/ui/avatar";
import { routes } from "@/config/site";
import { formatAge } from "@/lib/prescription/patient";
import { cn } from "@/lib/utils";
import type { RxPatient } from "@/types/prescription";

const formatDate = (value: string) => value.slice(0, 10).split("-").reverse().join("-");

function BloodGroup({ name, group }: { name: string; group: string | null }) {
  if (!group) {
    const [first = "", ...rest] = name.trim().split(/\s+/);

    return <Avatar firstName={first} lastName={rest.at(-1) ?? ""} src={null} size="lg" className="rounded-2xl" />;
  }

  return (
    <div className="flex h-[4.25rem] w-[4.25rem] shrink-0 flex-col items-center justify-center rounded-2xl bg-red-50 text-red-700">
      <span className="sr-only">Blood group</span>
      <strong className="text-2xl font-bold leading-tight">{group}</strong>
      <span aria-hidden className="text-xs">
        Blood
      </span>
    </div>
  );
}

function Fact({ label, wide, children }: { label: string; wide?: boolean; children: ReactNode }) {
  if (!children) return null;

  return (
    <div className={cn("min-w-0", wide && "col-span-2 sm:col-span-1")}>
      <dt className="text-xs text-gray-500">{label}</dt>
      <dd className="mt-0.5 whitespace-pre-line break-words text-sm font-medium text-gray-900">{children}</dd>
    </div>
  );
}

export function PatientCard({
  patient,
  parent,
  actions,
  tabs,
}: {
  patient: RxPatient;
  parent: { id: number; name: string } | null;
  actions: ReactNode;
  tabs: ReactNode;
}) {
  const body = [patient.weight ? `${patient.weight} kg` : null, patient.height ? `${patient.height} cm` : null].filter(Boolean).join(", ");
  const summary = [patient.age ? formatAge(patient.age) : null, patient.gender, patient.code].filter(Boolean).join(", ");

  return (
    <section aria-label="Patient" className="overflow-hidden rounded-xl bg-white ring-1 ring-gray-200">
      <div className="flex flex-col gap-5 p-4 sm:px-6 sm:py-5">
        <div className="flex flex-wrap items-center gap-4">
          <BloodGroup name={patient.name} group={patient.bloodGroup} />
          <div className="min-w-0 flex-1 basis-40">
            <h2 className="break-words text-xl font-semibold text-gray-900">{patient.name}</h2>
            <p className="mt-0.5 text-sm text-gray-500">{summary}</p>
            {parent ? (
              <Link
                href={routes.rxPatient(parent.id)}
                className="mt-1 inline-flex max-w-full items-center gap-1.5 text-sm font-medium text-brand-700 hover:underline"
              >
                <CornerLeftUp className="h-4 w-4 shrink-0" aria-hidden />
                <span className="truncate">Parent patient: {parent.name}</span>
              </Link>
            ) : null}
          </div>
          <div className="grid w-full grid-cols-[1fr_auto] gap-2 [&>:first-child]:col-span-2 md:flex md:w-auto">{actions}</div>
        </div>

        {patient.allergies.length > 0 || patient.conditions.length > 0 ? (
          <div className="flex flex-wrap items-center gap-x-5 gap-y-2.5 text-sm">
            {patient.allergies.length > 0 ? (
              <p className="inline-flex items-center gap-2 rounded-lg bg-red-50 px-3 py-1.5 font-semibold text-red-700">
                <TriangleAlert className="h-4 w-4 shrink-0" aria-hidden />
                <span className="min-w-0 break-words">Allergies: {patient.allergies.join(", ")}</span>
              </p>
            ) : null}
            {patient.conditions.length > 0 ? (
              <p className="min-w-0 break-words text-gray-500">
                Conditions: <strong className="font-semibold text-gray-900">{patient.conditions.join(", ")}</strong>
              </p>
            ) : null}
          </div>
        ) : null}

        <dl className="grid grid-cols-2 gap-x-4 gap-y-4 border-t border-gray-100 pt-4 empty:hidden sm:grid-cols-[repeat(auto-fit,minmax(13rem,1fr))]">
          <Fact label="Mobile">{patient.phone}</Fact>
          <Fact label="Date of birth">{patient.dateOfBirth ? formatDate(patient.dateOfBirth) : null}</Fact>
          <Fact label="Weight and height">{body}</Fact>
          <Fact label="City / area">{patient.city}</Fact>
          <Fact label="Guardian">{patient.guardianName}</Fact>
          <Fact label="Guardian mobile">{patient.guardianPhone}</Fact>
          <Fact label="Email" wide>
            {patient.email}
          </Fact>
          <Fact label="Address" wide>
            {patient.address}
          </Fact>
          <Fact label="Notes" wide>
            {patient.notes}
          </Fact>
        </dl>
      </div>
      {tabs}
    </section>
  );
}
