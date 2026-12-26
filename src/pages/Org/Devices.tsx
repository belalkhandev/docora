import { Head, usePage } from "@inertiajs/react";
import { MonitorSmartphone } from "lucide-react";
import { useTransition } from "react";
import { letDeviceBook } from "@/actions/devices";
import { PageHeader } from "@/components/layout/page-header";
import { DeviceCard, type Device } from "@/components/offline/device-card";
import { Notice } from "@/components/offline/notice";
import { OfflineCard } from "@/components/offline/offline-card";
import { Card, CardBody } from "@/components/ui/card";
import { Switch } from "@/components/ui/switch";
import { routes } from "@/config/site";
import { toastAction } from "@/lib/toast";

interface Props {
  devices: (Device & { takes_bookings: boolean })[];
}

export default function OrgDevices({ devices }: Props) {
  const { auth, impersonating } = usePage<{ auth: { user: { id: number } | null }; impersonating: unknown }>().props;
  const [isPending, startTransition] = useTransition();
  const booking = devices.filter((device) => !device.revoked && device.takes_bookings);

  const allow = (device: Device, takesBookings: boolean) =>
    startTransition(async () => {
      await toastAction(letDeviceBook(device.id, routes.orgDevices, takesBookings), "Saving…");
    });

  return (
    <>
      <Head title="Devices · Docora" />
      <PageHeader title="Devices" lead="Front desk computers that keep appointments and bills for work without internet." />
      <div className="space-y-5">
        {auth.user && !impersonating ? (
          <Card>
            <CardBody>
              <OfflineCard user={auth.user.id} isClinic />
            </CardBody>
          </Card>
        ) : null}
        {booking.length > 1 ? <Notice tone="warning">{booking.length} computers take appointments without internet. When the internet is away they can give two patients the same serial, and one of them gets another serial later.</Notice> : null}
        {devices.length === 0 ? (
          <Card className="flex flex-col items-center px-6 py-14 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
              <MonitorSmartphone className="h-6 w-6" />
            </span>
            <p className="mt-4 text-base font-semibold text-slate-900">No devices yet</p>
            <p className="mt-1 max-w-md text-sm text-slate-500">Computers where your staff turned offline use on appear here, with what each has not sent yet.</p>
          </Card>
        ) : null}
        {devices.map((device) => (
          <DeviceCard key={device.id} device={device} basePath={routes.orgDevices}>
            {device.revoked ? null : (
              <div className="flex items-center justify-between gap-4 border-t border-slate-100 pt-4">
                <div>
                  <p className="text-sm font-medium text-slate-900">Takes appointments without internet</p>
                  <p className="text-sm text-slate-500">Turn this on for one computer only, so two patients never get the same serial. Bills can be made on every computer.</p>
                </div>
                <Switch checked={device.takes_bookings} disabled={isPending} onChange={(on) => allow(device, on)} label={`${device.name} takes appointments without internet`} />
              </div>
            )}
          </DeviceCard>
        ))}
      </div>
    </>
  );
}
