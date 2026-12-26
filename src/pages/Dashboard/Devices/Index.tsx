import { Head, usePage } from "@inertiajs/react";
import { MonitorSmartphone } from "lucide-react";
import { DeviceCard, type Device } from "@/components/offline/device-card";
import { OfflineCard } from "@/components/offline/offline-card";
import { SettingsHeader } from "@/components/settings/settings-header";
import { settingsPage } from "@/components/settings/settings-layout";
import { Card, CardBody } from "@/components/ui/card";
import { routes } from "@/config/site";

interface Props {
  devices: Device[];
}

export default function DevicesIndex({ devices }: Props) {
  const { auth, impersonating } = usePage<{ auth: { user: { id: number } | null }; impersonating: unknown }>().props;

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

        {devices.map((device) => (
          <DeviceCard key={device.id} device={device} basePath={routes.dashboardDevices} />
        ))}
      </div>
    </>
  );
}

DevicesIndex.layout = settingsPage;
