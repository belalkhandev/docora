import type { ReactNode } from "react";
import { cn } from "@/lib/utils";

const tones = { warning: "border-amber-200 bg-amber-50 text-amber-800", problem: "border-rose-200 bg-rose-50 text-rose-800" };

export function Notice({ tone, children }: { tone: keyof typeof tones; children: ReactNode }) {
  return <p className={cn("rounded-lg border px-4 py-3 text-sm leading-6", tones[tone])}>{children}</p>;
}
