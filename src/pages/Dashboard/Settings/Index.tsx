import { Head } from "@inertiajs/react";
import { CalendarCheck2, ExternalLink } from "lucide-react";
import { useState, useTransition } from "react";
import { saveDoctorSettings } from "@/actions/doctors";
import { PageHeader } from "@/components/layout/page-header";
import { SettingsTabs } from "@/components/settings/settings-tabs";
import { buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Switch } from "@/components/ui/switch";
import { toastAction } from "@/lib/toast";

interface Props {
  settings: {
    accepts_appointments: boolean;
    slug: string;
    status: "draft" | "pending" | "published";
  };
}

export default function SettingsIndex({ settings }: Props) {
  const [accepting, setAccepting] = useState(settings.accepts_appointments);
  const [isPending, startTransition] = useTransition();

  function change(next: boolean) {
    const previous = accepting;
    setAccepting(next);
    startTransition(async () => {
      const result = await toastAction(saveDoctorSettings(next), "Saving…");
      if (!result.ok) setAccepting(previous);
    });
  }

  return (
    <>
      <Head title="General · Settings · Dashboard" />
      <PageHeader title="Settings" />
      <SettingsTabs />
      <div className="max-w-3xl space-y-5">
        <Card>
          <CardHeader
            title="Online appointments"
            description="Control whether patients can book you online."
          />
          <CardBody className="space-y-4">
            <div className="flex items-start justify-between gap-4">
              <div className="flex gap-3">
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                  <CalendarCheck2 className="h-5 w-5" />
                </span>
                <div>
                  <label htmlFor="accepts-appointments" className="text-sm font-semibold text-slate-900">
                    Accept online appointments
                  </label>
                  <p className="mt-0.5 text-sm text-slate-500">
                    {accepting
                      ? "The Book appointment button is shown on your public profile, articles and search results."
                      : "The Book appointment button is hidden and patients cannot book you online. Your profile stays visible."}
                  </p>
                </div>
              </div>
              <Switch
                id="accepts-appointments"
                checked={accepting}
                disabled={isPending}
                onChange={change}
                label="Accept online appointments"
              />
            </div>
            <p className="rounded-md bg-slate-50 px-4 py-3 text-xs text-slate-600">
              To stop one location only, switch off that chamber from the Chambers page. Appointments that are
              already booked are not affected.
            </p>
            {settings.status === "published" ? (
              <a
                href={`/doctors/${settings.slug}`}
                target="_blank"
                rel="noreferrer"
                className={buttonStyles({ variant: "secondary", size: "sm" })}
              >
                <ExternalLink className="h-3.5 w-3.5" />
                View public profile
              </a>
            ) : null}
          </CardBody>
        </Card>
      </div>
    </>
  );
}
