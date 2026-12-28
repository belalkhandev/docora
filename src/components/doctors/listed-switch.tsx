import { useTransition } from "react";
import { setDoctorListed } from "@/actions/admin";
import { Card } from "@/components/ui/card";
import { Switch } from "@/components/ui/switch";
import { toastAction } from "@/lib/toast";

/** Whether patients can find the doctor. Saved at once, apart from the form below it. */
export function ListedSwitch({ doctorId, listed }: { doctorId: number; listed: boolean }) {
  const [saving, startSaving] = useTransition();

  return (
    <Card className="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
      <div>
        <h2 className="text-base font-semibold text-slate-900">Show in public list</h2>
        <p className="mt-0.5 text-sm text-slate-500">
          {listed
            ? "Patients can find and book this doctor on the website and in the app once the profile is published."
            : "Hidden. Patients cannot find or book this doctor, who can still sign in and work."}
        </p>
      </div>
      <Switch
        checked={listed}
        disabled={saving}
        label="Show in public list"
        onChange={(next) => startSaving(async () => void (await toastAction(setDoctorListed(doctorId, next), "Saving…")))}
      />
    </Card>
  );
}
