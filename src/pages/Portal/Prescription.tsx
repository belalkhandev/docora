import { Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import type { ReactNode } from "react";
import { PortalLayout } from "@/components/portal/portal-layout";
import { Card } from "@/components/ui/card";
import { formatDate } from "@/lib/utils";

interface Medicine {
  name: string;
  generic: string;
  note: string;
  steps: { frequency: string; instruction: string; duration: string }[];
}

interface PrescriptionProps {
  prescription: {
    number: string | null;
    date: string;
    doctor: string | null;
    chamber: string | null;
    patient: { name: string; gender: string; age: string | null };
    complaints: string[];
    diagnoses: string[];
    investigations: string[];
    medicines: Medicine[];
    advices: string[];
    follow_up_date: string | null;
    follow_up_note: string;
  };
}

export default function Prescription({ prescription: rx }: PrescriptionProps) {
  return (
    <PortalLayout title={rx.number ?? "Prescription"}>
      <Link href="/patient" className="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800">
        <ArrowLeft className="h-4 w-4" aria-hidden />
        Back
      </Link>

      <Card className="overflow-hidden">
        <div className="border-b border-slate-100 px-5 py-4 sm:px-6">
          <p className="text-base font-semibold text-slate-900">{rx.doctor ?? "Doctor"}</p>
          <p className="mt-0.5 text-sm text-slate-500">
            {formatDate(rx.date)}
            {rx.chamber ? ` · ${rx.chamber}` : ""}
            {rx.number ? ` · ${rx.number}` : ""}
          </p>
          <p className="mt-2 text-sm text-slate-700">
            {rx.patient.name}
            {rx.patient.age ? `, ${rx.patient.age}` : ""}
          </p>
        </div>

        <div className="space-y-6 px-5 py-5 sm:px-6">
          <List title="Complaints" items={rx.complaints} />
          <List title="Diagnosis" items={rx.diagnoses} />
          <List title="Tests advised" items={rx.investigations} />

          {rx.medicines.length > 0 ? (
            <Block title="Medicines">
              <ul className="space-y-3">
                {rx.medicines.map((medicine, index) => (
                  <li key={index} className="rounded-md border border-slate-200 px-4 py-3">
                    <p className="text-sm font-medium text-slate-900">{medicine.name}</p>
                    {medicine.generic ? <p className="text-xs text-slate-500">{medicine.generic}</p> : null}
                    {medicine.steps.map((step, stepIndex) => (
                      <p key={stepIndex} className="mt-1 text-sm text-slate-700">
                        {[step.frequency, step.instruction, step.duration].filter(Boolean).join(" · ")}
                      </p>
                    ))}
                    {medicine.note ? <p className="mt-1 text-xs text-slate-500">{medicine.note}</p> : null}
                  </li>
                ))}
              </ul>
            </Block>
          ) : null}

          <List title="Advice" items={rx.advices} />

          {rx.follow_up_date ? (
            <Block title="Follow-up">
              <p className="text-sm text-slate-700">
                {formatDate(rx.follow_up_date)}
                {rx.follow_up_note ? ` · ${rx.follow_up_note}` : ""}
              </p>
            </Block>
          ) : null}
        </div>
      </Card>
    </PortalLayout>
  );
}

Prescription.layout = (page: ReactNode) => page;

function Block({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section>
      <h2 className="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{title}</h2>
      {children}
    </section>
  );
}

function List({ title, items }: { title: string; items: string[] }) {
  if (items.length === 0) return null;

  return (
    <Block title={title}>
      <ul className="list-disc space-y-1 pl-5 text-sm text-slate-700">
        {items.map((item, index) => (
          <li key={index}>{item}</li>
        ))}
      </ul>
    </Block>
  );
}
