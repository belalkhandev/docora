import { useTransition } from "react";
import { setDoctorListed } from "@/actions/admin";
import { Switch } from "@/components/ui/switch";
import { toastAction } from "@/lib/toast";

/** Whether patients can find the doctor. Saved at once, apart from the form around it. */
export function ListedSwitch({ doctorId, listed }: { doctorId: number; listed: boolean }) {
  const [saving, startSaving] = useTransition();

  return (
    <div className="flex items-center justify-between gap-4 border-t border-slate-100 pt-5">
      <div>
        <p className="text-sm font-medium text-slate-900">Show in public list</p>
        <p className="mt-0.5 text-sm text-slate-500">
          {listed
            ? "Patients can find and book this doctor while the status is Published."
            : "Hidden from patients. The doctor can still sign in and work."}
        </p>
      </div>
      <Switch
        checked={listed}
        disabled={saving}
        label="Show in public list"
        onChange={(next) => startSaving(async () => void (await toastAction(setDoctorListed(doctorId, next), "Saving…")))}
      />
    </div>
  );
}
