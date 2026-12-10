import { Head } from "@inertiajs/react";
import { AlarmClock, BellRing, CalendarCheck2, ExternalLink, FileText, Mail, MessageSquareText, type LucideIcon } from "lucide-react";
import { useState, useTransition } from "react";
import { saveDoctorSettings, type DoctorSettingsInput, type ReminderTiming } from "@/actions/doctors";
import { SettingsHeader } from "@/components/settings/settings-header";
import { settingsPage } from "@/components/settings/settings-layout";
import { buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Select } from "@/components/ui/field";
import { Switch } from "@/components/ui/switch";
import { toastAction } from "@/lib/toast";

interface Props {
  settings: {
    accepts_appointments: boolean;
    slug: string;
    status: "draft" | "pending" | "published";
    notifications: Omit<DoctorSettingsInput, "accepts_appointments">;
  };
}

type NotificationKey = "appointment_sms" | "appointment_email" | "reminder_sms" | "prescription_sms" | "follow_up_sms" | "follow_up_email";

const REMINDER_TIMINGS: { value: ReminderTiming; label: string }[] = [
  { value: "day_before", label: "The evening before, at 6 PM" },
  { value: "same_day", label: "The same morning, at 7:30 AM" },
];

const REMINDER_DAYS = [0, 1, 2, 3, 4, 5, 6, 7];

const reminderLabel = (days: number) => (days === 0 ? "On the follow-up day" : days === 1 ? "1 day before" : `${days} days before`);

const CHANNELS: { title: string; description: string; icon: LucideIcon; timing?: boolean; rows: { key: NotificationKey; label: string; hint: string; icon: LucideIcon }[] }[] = [
  {
    title: "Appointment updates",
    description: "Sent when a booking is received, confirmed, moved or cancelled, for both auto-confirmed and manually approved bookings.",
    icon: BellRing,
    rows: [
      { key: "appointment_sms", label: "SMS", hint: "To the mobile number given for the appointment.", icon: MessageSquareText },
      { key: "appointment_email", label: "Email", hint: "Only when the patient gave an email address.", icon: Mail },
    ],
  },
  {
    title: "Appointment reminders",
    description: "A reminder with the serial number and expected time, sent once to every confirmed patient. Each SMS is charged to your SMS balance.",
    icon: AlarmClock,
    timing: true,
    rows: [{ key: "reminder_sms", label: "SMS", hint: "To the mobile number given for the appointment.", icon: MessageSquareText }],
  },
  {
    title: "Prescription ready",
    description: "Sent when you finalize a prescription, with a link to read it in the patient portal.",
    icon: FileText,
    rows: [{ key: "prescription_sms", label: "SMS", hint: "To the mobile number on the patient record.", icon: MessageSquareText }],
  },
  {
    title: "Follow-up reminders",
    description: "Sent to patients whose finalized prescription has a follow-up date.",
    icon: BellRing,
    rows: [
      { key: "follow_up_sms", label: "SMS", hint: "To the mobile number on the patient record.", icon: MessageSquareText },
      { key: "follow_up_email", label: "Email", hint: "To the email given with the linked appointment.", icon: Mail },
    ],
  },
];

export default function SettingsIndex({ settings }: Props) {
  const [values, setValues] = useState<DoctorSettingsInput>({
    accepts_appointments: settings.accepts_appointments,
    ...settings.notifications,
  });
  const [isPending, startTransition] = useTransition();
  const accepting = values.accepts_appointments;
  const remindersOn = values.follow_up_sms || values.follow_up_email;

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
            {CHANNELS.map((group) => (
              <div key={group.title}>
                <div className="flex gap-3">
                  <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                    <group.icon className="h-5 w-5" />
                  </span>
                  <div>
                    <p className="text-sm font-semibold text-slate-900">{group.title}</p>
                    <p className="mt-0.5 text-sm text-slate-500">{group.description}</p>
                  </div>
                </div>
                <ul className="mt-3 divide-y divide-slate-100 rounded-md border border-slate-200">
                  {group.rows.map((row) => (
                    <li key={row.key} className="flex items-center justify-between gap-4 px-4 py-3">
                      <div className="flex items-center gap-3">
                        <row.icon className="h-4 w-4 shrink-0 text-slate-400" />
                        <div>
                          <p className="text-sm font-medium text-slate-800">{row.label}</p>
                          <p className="text-xs text-slate-500">{row.hint}</p>
                        </div>
                      </div>
                      <Switch
                        checked={values[row.key]}
                        disabled={isPending}
                        onChange={(next) => save({ [row.key]: next })}
                        label={`${group.title}: ${row.label}`}
                      />
                    </li>
                  ))}
                </ul>
                {group.timing ? (
                  <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <label htmlFor="reminder-timing" className="text-sm font-medium text-slate-800">
                      Send the reminder
                    </label>
                    <Select
                      id="reminder-timing"
                      value={values.reminder_timing}
                      disabled={isPending || !values.reminder_sms}
                      onChange={(event) => save({ reminder_timing: event.target.value as ReminderTiming })}
                      className="w-60"
                    >
                      {REMINDER_TIMINGS.map((timing) => (
                        <option key={timing.value} value={timing.value}>
                          {timing.label}
                        </option>
                      ))}
                    </Select>
                  </div>
                ) : null}
              </div>
            ))}
            <div className="flex flex-wrap items-center justify-between gap-3">
              <label htmlFor="follow-up-days" className="text-sm">
                <span className="block font-medium text-slate-800">Send the follow-up reminder</span>
                <span className="block text-xs text-slate-500">Reminders go out once, in the morning.</span>
              </label>
              <Select
                id="follow-up-days"
                value={values.follow_up_days_before}
                disabled={isPending || !remindersOn}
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
