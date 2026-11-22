"use client";

import { useEffect, type ReactNode } from "react";
import { createPortal } from "react-dom";
import { AnimatePresence, motion } from "framer-motion";
import { X } from "lucide-react";
import { cn } from "@/lib/utils";

interface RxDialogProps {
  open: boolean;
  onClose: () => void;
  title?: string;
  description?: string;
  children: ReactNode;
  className?: string;
  bare?: boolean;
}

export const dialogInput =
  "w-full rounded-sm border border-gray-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 transition";

export const dialogCancel =
  "inline-flex h-10 items-center rounded-md border border-gray-200 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-40";

export const dialogConfirm =
  "inline-flex h-10 items-center gap-2 rounded-md bg-[#136AFB] px-4 text-sm font-semibold text-white hover:bg-[#0f57d1] disabled:opacity-40";

export function RxDialog({ open, onClose, title, description, children, className, bare }: RxDialogProps) {
  useEffect(() => {
    if (!open) return;
    const close = (event: KeyboardEvent) => {
      if (event.key === "Escape") onClose();
    };
    window.addEventListener("keydown", close);
    return () => window.removeEventListener("keydown", close);
  }, [open, onClose]);

  if (typeof document === "undefined") return null;

  return createPortal(
    <AnimatePresence>
      {open ? (
        <>
          <motion.div
            className="fixed inset-0 z-[70] bg-black/40 print:hidden"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={onClose}
          />
          <motion.div
            role="dialog"
            aria-modal="true"
            aria-label={title}
            className={cn(
              "fixed left-1/2 top-1/2 z-[71] max-h-[calc(100dvh-2rem)] w-[calc(100vw-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-md bg-white shadow-xl ring-1 ring-gray-100 sm:w-full print:hidden",
              bare ? "flex flex-col overflow-hidden" : "overflow-y-auto p-4 sm:p-6",
              className,
            )}
            initial={{ opacity: 0, scale: 0.95, y: 10 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 10 }}
            transition={{ duration: 0.18, ease: "easeOut" }}
          >
            {!bare && (title || description) ? (
              <div className="mb-4">
                {title ? <h2 className="text-lg font-semibold text-gray-900">{title}</h2> : null}
                {description ? <p className="mt-1 text-sm text-gray-500">{description}</p> : null}
              </div>
            ) : null}
            {children}
            <button
              type="button"
              onClick={onClose}
              aria-label="Close"
              className="absolute right-4 top-4 text-gray-400 transition-colors hover:text-gray-600"
            >
              <X className="h-[18px] w-[18px]" />
            </button>
          </motion.div>
        </>
      ) : null}
    </AnimatePresence>,
    document.body,
  );
}
