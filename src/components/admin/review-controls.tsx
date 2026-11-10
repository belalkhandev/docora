"use client";

import { useState, useTransition } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/field";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";

interface ReviewControlsProps {
  onReview: (action: "approve" | "reject", note: string) => Promise<ActionResult>;
}

export function ReviewControls({ onReview }: ReviewControlsProps) {
  const [note, setNote] = useState("");
  const [isPending, startTransition] = useTransition();

  function review(action: "approve" | "reject") {
    startTransition(async () => {
      await toastAction(onReview(action, note.trim()), action === "approve" ? "Approving…" : "Rejecting…");
    });
  }

  return (
    <div className="flex flex-wrap items-center gap-2">
      <Input
        value={note}
        onChange={(event) => setNote(event.target.value)}
        maxLength={255}
        placeholder="Note (optional)"
        aria-label="Review note"
        className="h-8 w-40 text-xs"
      />
      <Button size="sm" variant="secondary" disabled={isPending} onClick={() => review("approve")} className="border-emerald-200 text-emerald-700 hover:border-emerald-300 hover:bg-emerald-50">
        Approve
      </Button>
      <Button size="sm" variant="secondary" disabled={isPending} onClick={() => review("reject")} className="border-rose-200 text-rose-700 hover:border-rose-300 hover:bg-rose-50">
        Reject
      </Button>
    </div>
  );
}
