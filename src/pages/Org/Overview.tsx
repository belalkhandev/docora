import { Head } from "@inertiajs/react";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Card, CardBody, CardHeader } from "@/components/ui/card";

interface Props {
  organization: { name: string; type: string; status: "pending" | "active" | "suspended"; verified: boolean; capabilities: string[] };
  role: string;
}

const upcoming = [
  { title: "Doctors", text: "Invite your doctors by phone or BMDC number. They join once they accept." },
  { title: "Seats and billing", text: "Pay for your doctors' appointments and prescriptions in one invoice." },
  { title: "Medicines", text: "Add your own medicines so they show up when your doctors write a prescription." },
];

export default function OrgOverview({ organization }: Props) {
  return (
    <>
      <Head title={`${organization.name} · Docora`} />
      <PageHeader title={organization.name} lead={organization.type} />
      <div className="space-y-4">
        {organization.status === "pending" ? (
          <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Docora is checking your documents. You can look around now; inviting doctors opens once your account is approved.
          </div>
        ) : null}
        <Card>
          <CardHeader
            title="Your organization"
            action={<Badge tone={organization.status === "active" ? "success" : "warning"}>{organization.status === "active" ? "Verified" : "Pending review"}</Badge>}
          />
          <CardBody>
            <p className="text-sm text-slate-600">Your organization panel is set up. These parts are coming next:</p>
            <ul className="mt-4 grid gap-3 sm:grid-cols-3">
              {upcoming.map((item) => (
                <li key={item.title} className="rounded-lg border border-slate-200 p-4">
                  <p className="text-sm font-semibold text-slate-900">{item.title}</p>
                  <p className="mt-1 text-sm text-slate-600">{item.text}</p>
                </li>
              ))}
            </ul>
          </CardBody>
        </Card>
      </div>
    </>
  );
}
