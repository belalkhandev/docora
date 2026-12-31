import { useRef, useState } from "react";
import { uploadLabReport } from "@/lib/lab";
import { toastAction } from "@/lib/toast";
import type { ActionResult } from "@/types/api";

export function useLabActions() {
  const [busy, setBusy] = useState<number | null>(null);
  const picker = useRef<HTMLInputElement>(null);
  const uploadFor = useRef<number | null>(null);

  async function act(id: number, task: Promise<ActionResult>, loading = "Saving…") {
    setBusy(id);
    try {
      return await toastAction(task, loading);
    } finally {
      setBusy(null);
    }
  }

  function choose(id: number) {
    uploadFor.current = id;
    picker.current?.click();
  }

  const fileInput = (
    <input
      ref={picker}
      type="file"
      accept="application/pdf,image/jpeg,image/png,image/webp"
      className="hidden"
      aria-label="Report file"
      onChange={(event) => {
        const file = event.target.files?.[0];
        const id = uploadFor.current;
        event.target.value = "";
        if (file && id !== null) void act(id, uploadLabReport(id, file), "Uploading…");
      }}
    />
  );

  return { busy, act, choose, fileInput };
}
