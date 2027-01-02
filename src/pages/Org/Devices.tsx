import { Head } from "@inertiajs/react";
import { DeviceCard, type Device } from "@/components/devices/device-card";
import { PageHeader } from "@/components/layout/page-header";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";

/** Not in the menu. The day closing links here while a computer may still hold bills from when the website worked offline. */
export default function OrgDevices({ devices }: { devices: Device[] }) {
  return (
    <>
      <Head title="Devices · Docora" />
      <PageHeader title="Devices" lead="Computers that kept appointments and bills for work without internet. Opening Docora on them sends what is left." />
      <div className="space-y-5">
        {devices.length === 0 ? <Card className="px-6 py-14 text-center text-sm text-slate-500">No devices</Card> : null}
        {devices.map((device) => (
          <DeviceCard key={device.id} device={device} basePath={routes.orgDevices} />
        ))}
      </div>
    </>
  );
}
