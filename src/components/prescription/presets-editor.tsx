"use client";

import { useState, useTransition, type KeyboardEvent } from "react";
import {
  ClipboardList,
  Clock,
  FlaskConical,
  HeartPulse,
  ListChecks,
  MessageSquareText,
  Pill,
  Plus,
  Stethoscope,
  Trash2,
  Utensils,
  type LucideIcon,
} from "lucide-react";
import { toast } from "sonner";
import { saveRxPresets } from "@/actions/prescriptions";
import { PageHeader } from "@/components/layout/page-header";
import { cn } from "@/lib/utils";
import { RX_PRESET_KEYS, type RxPresetKey, type RxPresets } from "@/types/prescription";

const labels: Record<RxPresetKey, { title: string; hint: string; icon: LucideIcon }> = {
  complaints: { title: "Complaints", hint: "Symptoms patients usually report", icon: MessageSquareText },
  examinations: { title: "Examination", hint: "Findings you note on examination", icon: Stethoscope },
  diagnoses: { title: "Diagnoses", hint: "Conditions you diagnose most often", icon: HeartPulse },
  investigations: { title: "Investigations", hint: "Tests you commonly advise", icon: FlaskConical },
  advices: { title: "Advice", hint: "Lifestyle and care advice", icon: ListChecks },
  medicines: { title: "Medicines", hint: "Medicine names with strength", icon: Pill },
  doses: { title: "Dose patterns", hint: "Morning + noon + night, e.g. 1+0+1", icon: ClipboardList },
  durations: { title: "Durations", hint: "How long to continue a medicine", icon: Clock },
  instructions: { title: "Instructions", hint: "When or how to take a medicine", icon: Utensils },
};

const input =
  "w-full rounded-sm border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 transition";

export function PresetsEditor({ initial }: { initial: RxPresets }) {
  const [presets, setPresets] = useState(initial);
  const [active, setActive] = useState<RxPresetKey>("complaints");
  const [draft, setDraft] = useState("");
  const [isPending, startTransition] = useTransition();
  const items = presets[active];

  function add() {
    const value = draft.trim();
    if (value && !items.includes(value)) setPresets({ ...presets, [active]: [...items, value] });
    setDraft("");
  }

  function handleKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key === "Enter") {
      event.preventDefault();
      add();
    }
  }

  function save() {
    startTransition(async () => {
      const result = await saveRxPresets(presets);
      if (result.ok) toast.success("Quick presets saved");
      else toast.error(Object.values(result.fieldErrors)[0] ?? result.message);
    });
  }

  return (
    <>
      <PageHeader
        title="Quick presets"
        actions={
          <button
            type="button"
            disabled={isPending}
            onClick={save}
            className="inline-flex h-9 items-center rounded-md bg-[#136AFB] px-5 text-sm font-medium text-white hover:bg-[#0f57d1] disabled:opacity-40"
          >
            Save
          </button>
        }
      />
      <div className="grid grid-cols-1 gap-4 lg:grid-cols-4">
        <nav aria-label="Preset types" className="rounded-2xl bg-white p-2 ring-1 ring-gray-100 lg:col-span-1 lg:self-start">
          {RX_PRESET_KEYS.map((key) => {
            const Icon = labels[key].icon;

            return (
              <button
                key={key}
                type="button"
                onClick={() => {
                  setActive(key);
                  setDraft("");
                }}
                aria-pressed={key === active}
                className={cn(
                  "flex w-full items-start gap-3 rounded-md px-3 py-2.5 text-left transition",
                  key === active ? "bg-blue-50 text-blue-700" : "text-gray-700 hover:bg-gray-50",
                )}
              >
                <Icon className="mt-0.5 h-4 w-4 shrink-0" />
                <span className="min-w-0 flex-1">
                  <span className="block text-sm font-medium">{labels[key].title}</span>
                  <span className="block text-xs text-gray-500">{labels[key].hint}</span>
                </span>
                <span className="text-xs tabular-nums text-gray-400">{presets[key].length}</span>
              </button>
            );
          })}
        </nav>

        <div className="lg:col-span-3">
          <div className="rounded-2xl bg-white ring-1 ring-gray-100">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3">
              <h3 className="text-sm font-semibold text-gray-900">{labels[active].title}</h3>
              <span className="text-xs text-gray-400">{items.length} saved</span>
            </div>
            <div className="p-4">
              <p className="mb-3 text-xs text-gray-500">
                These appear as suggestions while you write a prescription. Type and press Enter to add one.
              </p>
              <div className="mb-4 flex max-w-xl gap-2">
                <input
                  value={draft}
                  onChange={(event) => setDraft(event.target.value)}
                  onKeyDown={handleKeyDown}
                  placeholder="Type and press Enter to add"
                  aria-label={`Add to ${labels[active].title}`}
                  className={input}
                />
                <button
                  type="button"
                  onClick={add}
                  disabled={!draft.trim()}
                  className="inline-flex h-[42px] shrink-0 items-center gap-1.5 rounded-md bg-[#136AFB] px-4 text-sm font-semibold text-white hover:bg-[#0f57d1] disabled:opacity-40"
                >
                  <Plus className="h-3.5 w-3.5" /> Add
                </button>
              </div>
              {items.length === 0 ? (
                <p className="py-6 text-center text-sm text-gray-400">Nothing saved here yet.</p>
              ) : (
                <div className="divide-y divide-gray-100">
                  {items.map((item) => (
                    <div key={item} className="flex items-center gap-3 py-2.5">
                      <p className="min-w-0 flex-1 truncate text-sm font-medium text-gray-900">{item}</p>
                      <button
                        type="button"
                        onClick={() => setPresets({ ...presets, [active]: items.filter((value) => value !== item) })}
                        aria-label={`Remove ${item}`}
                        title="Delete"
                        className="text-gray-400 hover:text-red-600"
                      >
                        <Trash2 className="h-3.5 w-3.5" />
                      </button>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </div>
        </div>
      </div>
    </>
  );
}
