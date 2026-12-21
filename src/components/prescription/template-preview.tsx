"use client";

import { AnimatePresence, motion } from "framer-motion";
import { X } from "lucide-react";
import { useEffect } from "react";
import { createPortal } from "react-dom";
import { buttonStyles } from "@/components/ui/button";
import { emptyContent } from "@/lib/prescription/content";
import { TEMPLATE_PATIENT } from "@/lib/prescription/template-patient";
import type { RxLayout, RxPrintLayout, RxTemplate } from "@/types/prescription";
import { PadSheet } from "./pad-sheet";
import type { SheetChamber, SheetDoctor } from "./sheet";

interface TemplatePreviewProps {
  template: RxTemplate | null;
  doctor: SheetDoctor;
  chamber: SheetChamber | null;
  layout: RxLayout;
  print: RxPrintLayout;
  patient?: string | null;
  onClose: () => void;
  onUse: (template: RxTemplate, mode: "merge" | "replace") => void;
}

export function TemplatePreview({ template, doctor, chamber, layout, print, patient, onClose, onUse }: TemplatePreviewProps) {
  useEffect(() => {
    if (!template) return;
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") onClose();
    };
    window.addEventListener("keydown", onKey);

    return () => window.removeEventListener("keydown", onKey);
  }, [template, onClose]);

  if (typeof document === "undefined") return null;

  return createPortal(
    <AnimatePresence>
      {template ? (
        <div className="fixed inset-0 z-50">
          <motion.button
            type="button"
            aria-label="Close preview"
            onClick={onClose}
            className="absolute inset-0 bg-slate-900/40"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.2 }}
          />
          <motion.aside
            role="dialog"
            aria-modal="true"
            aria-label={`Preview of ${template.name}`}
            className="absolute inset-y-0 right-0 flex w-full flex-col bg-white shadow-2xl sm:w-[min(65vw,60rem)] sm:min-w-[26rem]"
            initial={{ x: "100%" }}
            animate={{ x: 0 }}
            exit={{ x: "100%" }}
            transition={{ duration: 0.28, ease: [0.16, 1, 0.3, 1] }}
          >
            <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
              <div className="min-w-0">
                <h2 className="truncate font-display text-lg font-bold tracking-tight text-slate-900">{template.name}</h2>
                {template.group?.trim() ? <p className="mt-0.5 truncate text-sm text-slate-400">{template.group.trim()}</p> : null}
              </div>
              <button
                type="button"
                onClick={onClose}
                aria-label="Close"
                className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200"
              >
                <X className="h-[18px] w-[18px]" />
              </button>
            </div>

            <div className="flex-1 overflow-y-auto bg-slate-100 p-4">
              <PadSheet
                doctor={doctor}
                chamber={chamber}
                layout={layout}
                print={print}
                patient={TEMPLATE_PATIENT}
                date={new Date().toISOString().slice(0, 10)}
                content={{ ...emptyContent(), ...template.content }}
              />
            </div>

            {patient ? (
              <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-4">
                <p className="min-w-0 truncate text-sm text-slate-500">
                  Writing for <span className="font-medium text-slate-800">{patient}</span>
                </p>
                <div className="flex shrink-0 gap-2">
                  <button type="button" onClick={() => onUse(template, "replace")} className={buttonStyles({ variant: "secondary" })}>
                    Replace
                  </button>
                  <button type="button" onClick={() => onUse(template, "merge")} className={buttonStyles()}>
                    Use in prescription
                  </button>
                </div>
              </div>
            ) : null}
          </motion.aside>
        </div>
      ) : null}
    </AnimatePresence>,
    document.body,
  );
}
