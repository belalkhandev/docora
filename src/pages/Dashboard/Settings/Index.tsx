import { Head, Link, usePage } from "@inertiajs/react";
import { BellRing, CalendarCheck2, ExternalLink, Mail, MessageSquareText, type LucideIcon } from "lucide-react";
import { useState, useTransition } from "react";
import { saveDoctorSettings, type DoctorSettingsInput } from "@/actions/doctors";
import { SettingsHeader } from "@/components/settings/settings-header";
import { settingsPage } from "@/components/settings/settings-layout";
import { buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Select } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { toastAction } from "@/lib/toast";

interface Props {
  settings: {
    accepts_appointments: boolean;
    slug: string;
    status: "draft" | "pending" | "published";
    notifications: Omit<DoctorSettingsInput, "accepts_appointments">;
  };
}

type NotificationKey = "appointment_email" | "follow_up_email";

const REMINDER_DAYS = [0, 1, 2, 3, 4, 5, 6, 7];

const reminderLabel = (days: number) => (days === 0 ? "On the follow-up day" : days === 1 ? "1 day before" : `${days} days before`);

const CHANNELS: { key: NotificationKey; title: string; description: string; icon: LucideIcon }[] = [
  {
    key: "appointment_email",
    title: "Appointment emails",
    description: "Sent when a booking is received, confirmed, moved or cancelled. Only when the patient gave an email address.",
    icon: Mail,
  },
  {
    key: "follow_up_email",
    title: "Follow-up emails",
    description: "Sent before the follow-up date of a finalized prescription, to the email given with the linked appointment.",
    icon: BellRing,
  },
];

export default function SettingsIndex({ settings }: Props) {
  const [values, setValues] = useState<DoctorSettingsInput>({
    accepts_appointments: settings.accepts_appointments,
    appointment_email: settings.notifications.appointment_email,
    follow_up_email: settings.notifications.follow_up_email,
    follow_up_days_before: settings.notifications.follow_up_days_before,
  });
  const smsManagedBy = usePage<{ panel: { doctor: { smsManagedBy?: string | null } | null } | null }>().props.panel?.doctor?.smsManagedBy;
  const [isPending, startTransition] = useTransition();
  const accepting = values.accepts_appointments;

  function save(patch: Partial<DoctorSettingsInput>, message?: string) {
    const previous = values;
    const next = { ...values, ...patch };
    setValues(next);
    startTransition(async () => {
      const result = await toastAction(saveDoctorSettings(next, message), "Saving…");
      if (!result.ok) setValues(previous);
    });
  }

  const change = (next: boolean) =>
    save({ accepts_appointments: next }, next ? "Online appointments are on." : "Online appointments are off.");

  return (
    <>
      <Head title="General · Settings · Dashboard" />
      <SettingsHeader />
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

        <Card>
          <CardHeader title="Patient notifications" description="Choose which messages patients get and how." />
          <CardBody className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-md bg-slate-50 px-4 py-3">
              <p className="flex min-w-0 flex-1 items-start gap-2 text-sm text-slate-700">
                <MessageSquareText className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                {smsManagedBy
                  ? `${smsManagedBy} sends and pays for the SMS of your chambers.`
                  : "Switch each SMS on or off, or stop all of them, in SMS settings."}
              </p>
              {smsManagedBy ? null : (
                <Link href={routes.dashboardSmsSettings} className={buttonStyles({ variant: "secondary", size: "sm" })}>
                  SMS settings
                </Link>
              )}
            </div>
            {CHANNELS.map((channel) => (
              <div key={channel.key} className="flex items-start justify-between gap-4">
                <div className="flex gap-3">
                  <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                    <channel.icon className="h-5 w-5" />
                  </span>
                  <div>
                    <p className="text-sm font-semibold text-slate-900">{channel.title}</p>
                    <p className="mt-0.5 text-sm text-slate-500">{channel.description}</p>
                  </div>
                </div>
                <Switch checked={values[channel.key]} disabled={isPending} onChange={(next) => save({ [channel.key]: next })} label={channel.title} />
              </div>
            ))}
            <div className="flex flex-wrap items-center justify-between gap-3">
              <label htmlFor="follow-up-days" className="text-sm">
                <span className="block font-medium text-slate-800">Send the follow-up email</span>
                <span className="block text-xs text-slate-500">Reminders go out once, in the morning.</span>
              </label>
              <Select
                id="follow-up-days"
                value={values.follow_up_days_before}
                disabled={isPending || !values.follow_up_email}
                onChange={(event) => save({ follow_up_days_before: Number(event.target.value) })}
                className="w-52"
              >
                {REMINDER_DAYS.map((days) => (
                  <option key={days} value={days}>
                    {reminderLabel(days)}
                  </option>
                ))}
              </Select>
            </div>
          </CardBody>
        </Card>
      </div>
    </>
  );
}

SettingsIndex.layout = settingsPage;
