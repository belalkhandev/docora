import { Head, usePage } from "@inertiajs/react";
import { CloudDownload, CloudUpload, MonitorSmartphone, Trash2 } from "lucide-react";
import { useTransition } from "react";
import { removeDevice } from "@/actions/devices";
import { OfflineCard } from "@/components/offline/offline-card";
import { SettingsHeader } from "@/components/settings/settings-header";
import { settingsPage } from "@/components/settings/settings-layout";
import { Button } from "@/components/ui/button";
import { Card, CardBody } from "@/components/ui/card";
import { toastAction } from "@/lib/toast";
import { cn } from "@/lib/utils";

interface Device {
  id: number;
  name: string;
  code: string;
  used_by: string | null;
  platform: string | null;
  app_version: string | null;
  last_seen_at: string | null;
  last_pulled_at: string | null;
  last_pushed_at: string | null;
  last_synced_at: string | null;
  registered_at: string;
  revoked: boolean;
  pending: Record<string, number>;
  pending_push: number;
  failed: number;
  pending_pull: number;
}

interface Props {
  devices: Device[];
}

const typeLabels: Record<string, string> = {
  patient: "Patients",
  appointment: "Appointments",
  prescription: "Prescriptions",
  rx_template: "Templates",
  rx_setting: "Settings",
  vital: "Vitals",
  dosage_default: "Saved doses",
};

const formatter = new Intl.DateTimeFormat(undefined, { dateStyle: "medium", timeStyle: "short" });

const when = (value: string | null) => (value ? formatter.format(new Date(value)) : "Never");

function state(device: Device) {
  if (device.revoked) return { label: "Removed", tone: "bg-slate-100 text-slate-600" };
  if (device.failed > 0) return { label: "Needs attention", tone: "bg-rose-50 text-rose-700" };
  if (device.pending_push > 0 || device.pending_pull > 0) return { label: "Not fully synced", tone: "bg-amber-50 text-amber-700" };
  return { label: "Synced", tone: "bg-emerald-50 text-emerald-700" };
}

function Counter({ icon, label, value }: { icon: React.ReactNode; label: string; value: number }) {
  return (
    <div className="flex items-center gap-3 rounded-lg border border-slate-200 px-4 py-3">
      <span className={cn("flex h-9 w-9 items-center justify-center rounded-full", value > 0 ? "bg-amber-50 text-amber-700" : "bg-slate-100 text-slate-500")}>{icon}</span>
      <div>
        <p className="text-xs font-medium text-slate-500">{label}</p>
        <p className="text-lg font-semibold text-slate-900">{value}</p>
      </div>
    </div>
  );
}

export default function DevicesIndex({ devices }: Props) {
  const { auth, impersonating } = usePage<{ auth: { user: { id: number } | null }; impersonating: unknown }>().props;
  const [isPending, startTransition] = useTransition();

  function remove(device: Device) {
    if (!window.confirm(`Remove ${device.name}? It will stop syncing and must be set up again.`)) return;
    startTransition(async () => {
      await toastAction(removeDevice(device.id), "Removing device…");
    });
  }

  return (
    <>
      <Head title="Devices · Settings · Dashboard" />
      <SettingsHeader />
      <div className="space-y-5">
        {auth.user && !impersonating ? (
          <Card>
            <CardBody>
              <OfflineCard user={auth.user.id} />
            </CardBody>
          </Card>
        ) : null}
        {devices.length === 0 ? (
          <Card className="flex flex-col items-center px-6 py-14 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
              <MonitorSmartphone className="h-6 w-6" />
            </span>
            <p className="mt-4 text-base font-semibold text-slate-900">No devices yet</p>
            <p className="mt-1 max-w-md text-sm text-slate-500">
              Computers and phones that keep your data for offline use appear here, yours and your assistants', with what each has not synced yet.
            </p>
          </Card>
        ) : null}

        {devices.map((device) => {
          const status = state(device);

          return (
            <Card key={device.id} className={cn(device.revoked && "opacity-70")}>
              <CardBody className="space-y-5">
                <div className="flex flex-wrap items-start justify-between gap-4">
                  <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2.5">
                      <h2 className="text-base font-semibold text-slate-900">{device.name}</h2>
                      <span className={cn("rounded-full px-2.5 py-0.5 text-xs font-semibold", status.tone)}>{status.label}</span>
                      <span className="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-600">{device.code}</span>
                    </div>
                    <p className="mt-1 text-sm text-slate-500">
                      {[device.used_by, device.platform, device.app_version ? `v${device.app_version}` : null, `Registered ${when(device.registered_at)}`].filter(Boolean).join(" · ")}
                    </p>
                  </div>
                  {!device.revoked ? (
                    <Button variant="danger" size="sm" disabled={isPending} onClick={() => remove(device)}>
                      <Trash2 className="h-3.5 w-3.5" />
                      Remove
                    </Button>
                  ) : null}
                </div>

                <div className="grid gap-3 sm:grid-cols-3">
                  <Counter icon={<CloudUpload className="h-4 w-4" />} label="Waiting to upload from device" value={device.pending_push} />
                  <Counter icon={<CloudDownload className="h-4 w-4" />} label="Waiting to download to device" value={device.pending_pull} />
                  <Counter icon={<CloudUpload className="h-4 w-4" />} label="Failed on device" value={device.failed} />
                </div>

                {device.pending_push > 0 ? (
                  <p className="text-sm text-slate-600">
                    {Object.entries(device.pending)
                      .filter(([, count]) => count > 0)
                      .map(([type, count]) => `${count} ${typeLabels[type] ?? type}`)
                      .join(", ")}{" "}
                    not uploaded yet.
                  </p>
                ) : null}

                <dl className="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-4">
                  {[
                    ["Last seen", device.last_seen_at],
                    ["Last full sync", device.last_synced_at],
                    ["Last upload", device.last_pushed_at],
                    ["Last download", device.last_pulled_at],
                  ].map(([label, value]) => (
                    <div key={label}>
                      <dt className="text-xs font-medium text-slate-500">{label}</dt>
                      <dd className="text-slate-900">{when(value)}</dd>
                    </div>
                  ))}
                </dl>
              </CardBody>
            </Card>
          );
        })}
      </div>
    </>
  );
}

DevicesIndex.layout = settingsPage;
