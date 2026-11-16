"use client";

import { useState } from "react";
import { LogOut, VenetianMask } from "lucide-react";
import { stopImpersonating } from "@/actions/admin";
import { routes } from "@/config/site";

export interface Impersonating {
  name: string;
  admin: string | null;
}

export function ImpersonationBanner({ info }: { info: Impersonating }) {
  const [busy, setBusy] = useState(false);

  async function exit() {
    setBusy(true);
    const result = await stopImpersonating();
    if (result.ok) window.location.assign(routes.adminUsers);
    else setBusy(false);
  }

  return (
    <div
      role="status"
      className="sticky top-0 z-40 flex h-9 items-center justify-center gap-3 bg-amber-500 px-4 text-sm font-medium text-amber-950"
    >
      <VenetianMask className="h-4 w-4 shrink-0" />
      <span className="truncate">
        You are viewing the app as <strong className="font-semibold">{info.name}</strong>
        {info.admin ? ` (signed in as ${info.admin})` : ""}
      </span>
      <button
        type="button"
        disabled={busy}
        onClick={exit}
        className="inline-flex shrink-0 items-center gap-1.5 rounded-md bg-amber-950 px-2.5 py-1 text-xs font-semibold text-amber-50 hover:bg-amber-900 disabled:opacity-60"
      >
        <LogOut className="h-3.5 w-3.5" />
        Exit
      </button>
    </div>
  );
}
