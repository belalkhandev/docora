"use client";

import { useState, type MouseEvent } from "react";
import { useRouter } from "next/navigation";
import { CalendarClock, CornerDownRight, LoaderCircle } from "lucide-react";
import { toast } from "sonner";
import { startFollowUp } from "@/actions/prescriptions";
import { routes } from "@/config/site";
import { cn, toISODate } from "@/lib/utils";
import type { RxSummary } from "@/types/prescription";

export function FollowUpBadge({ row }: { row: Pick<RxSummary, "followUpOfId" | "followUpOfNumber"> }) {
  if (!row.followUpOfId) return null;

  return (
    <span className="mt-1 inline-flex items-center gap-1 rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700">
      <CornerDownRight className="h-3 w-3" />
      Follow-up{row.followUpOfNumber ? ` of ${row.followUpOfNumber}` : ""}
    </span>
  );
}

function shortDate(value: string) {
  const [year, month, day] = value.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
}

export function FollowUpButton({ row, className }: { row: Pick<RxSummary, "id" | "status" | "followUpDate" | "followUpId">; className?: string }) {
  const router = useRouter();
  const [busy, setBusy] = useState(false);

  if (row.status !== "finalized" || !row.followUpDate) return null;

  const due = row.followUpDate <= toISODate(new Date());

  async function open(event: MouseEvent) {
    event.stopPropagation();
    if (row.followUpId) {
      router.push(`${routes.rxWrite}/${row.followUpId}`);
      return;
    }
    setBusy(true);
    const result = await startFollowUp(row.id);
    if (result.ok && result.data) router.push(`${routes.rxWrite}/${result.data}`);
    else {
      setBusy(false);
      toast.error(result.ok ? "Could not start the follow-up." : result.message);
    }
  }

  return (
    <button
      type="button"
      onClick={open}
      disabled={busy}
      title={`Follow-up on ${shortDate(row.followUpDate!)}`}
      className={cn(
        "inline-flex h-8 items-center gap-1.5 whitespace-nowrap rounded-md border px-2.5 text-xs font-semibold transition disabled:opacity-60",
        row.followUpId
          ? "border-violet-200 bg-violet-50 text-violet-700 hover:bg-violet-100"
          : due
            ? "border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100"
            : "border-gray-200 bg-white text-gray-700 hover:border-gray-400",
        className,
      )}
    >
      {busy ? <LoaderCircle className="h-3.5 w-3.5 animate-spin" /> : <CalendarClock className="h-3.5 w-3.5" />}
      {row.followUpId ? "Open follow-up" : "Follow-up"}
      {row.followUpId ? null : <span className="font-normal opacity-70">{shortDate(row.followUpDate!)}</span>}
    </button>
  );
}
