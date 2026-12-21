"use client";

import { useCallback, useRef, useState } from "react";
import { CalendarClock, ListOrdered, Phone } from "lucide-react";
import { cn } from "@/lib/utils";
import { useOutside } from "./editor/ui";

export interface PatientSerial {
  id: number;
  serial: number | string;
  visit: string;
  name: string;
  time: string;
  age: string;
  gender: string;
  phone: string;
  reason: string;
  status: "pending" | "confirmed" | "completed" | "cancelled";
}

const statusTone: Record<PatientSerial["status"], string> = {
  pending: "bg-amber-50 text-amber-700",
  confirmed: "bg-emerald-50 text-emerald-700",
  completed: "bg-slate-100 text-slate-500",
  cancelled: "bg-rose-50 text-rose-600",
};

export function SerialPicker({
  serials,
  onPick,
}: {
  serials: PatientSerial[];
  onPick: (id: number) => void;
}) {
  const [open, setOpen] = useState(false);
  const box = useRef<HTMLDivElement>(null);
  const close = useCallback(() => setOpen(false), []);
  useOutside(box, close, open);

  if (serials.length === 0) return null;

  return (
    <div ref={box} className="relative shrink-0">
      <button
        type="button"
        onClick={() => setOpen((current) => !current)}
        aria-expanded={open}
        title="Appointment Serial"
        className={cn(
          "inline-flex h-9 items-center gap-2 rounded-md border px-3 text-sm font-medium transition",
          open
            ? "border-[#136AFB] bg-blue-50 text-[#136AFB]"
            : "border-slate-300 bg-white text-slate-700 hover:border-[#136AFB] hover:text-[#136AFB]",
        )}
      >
        <ListOrdered className="h-4 w-4" />
        <span className="max-xl:sr-only">Appointment Serial</span>
        <span className="font-semibold text-[#136AFB]">{serials.length}</span>
      </button>

      {open ? (
        <div className="absolute right-0 top-full z-50 mt-1 w-[26rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-slate-200">
          <div className="thin-scrollbar max-h-[26rem] divide-y divide-slate-100 overflow-y-auto p-1.5">
            {serials.map((serial) => {
              const female = serial.gender === "female";

              return (
                <button
                  key={serial.id}
                  type="button"
                  onClick={() => {
                    setOpen(false);
                    onPick(serial.id);
                  }}
                  className="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left transition hover:bg-blue-50"
                >
                  <span
                    className={cn(
                      "flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold",
                      female ? "bg-rose-50 text-rose-600" : "bg-sky-50 text-sky-700",
                    )}
                  >
                    {serial.serial}
                  </span>
                  <span className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-semibold text-slate-900">{serial.name}</span>
                    <span className="mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-slate-500">
                      <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium capitalize text-slate-600">
                        {[serial.gender, serial.age].filter(Boolean).join(" · ")}
                      </span>
                      {serial.phone ? (
                        <span className="flex items-center gap-1">
                          <Phone className="h-[11px] w-[11px] shrink-0 text-slate-400" strokeWidth={1.8} />
                          {serial.phone}
                        </span>
                      ) : null}
                    </span>
                    {serial.reason ? (
                      <span className="mt-0.5 block truncate text-xs text-slate-400">{serial.reason}</span>
                    ) : null}
                  </span>
                  <span className="flex shrink-0 flex-col items-end gap-1">
                    <span className="inline-flex items-center gap-1 text-xs font-semibold text-slate-700">
                      <CalendarClock className="h-3.5 w-3.5 text-slate-400" />
                      {serial.time ? `~ ${serial.time}` : serial.visit}
                    </span>
                    <span
                      className={cn(
                        "rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide",
                        statusTone[serial.status],
                      )}
                    >
                      {serial.status}
                    </span>
                  </span>
                </button>
              );
            })}
          </div>
        </div>
      ) : null}
    </div>
  );
}
