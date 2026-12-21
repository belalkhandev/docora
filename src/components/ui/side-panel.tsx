import { motion } from "framer-motion";
import { LoaderCircle } from "lucide-react";
import { useEffect, useRef, type ReactNode } from "react";
import { cn } from "@/lib/utils";

interface SidePanelProps {
  label: string;
  onClose: () => void;
  /** The width from the `sm` screen size up. */
  width?: string;
  children: ReactNode;
}

export function PanelMessage({ children }: { children: ReactNode }) {
  return <p className="px-6 py-12 text-center text-sm text-slate-500">{children}</p>;
}

export function PanelLoading({ label }: { label: string }) {
  return (
    <div role="status" className="flex justify-center py-12 text-slate-400">
      <LoaderCircle className="h-5 w-5 animate-spin" />
      <span className="sr-only">{label}</span>
    </div>
  );
}

/** A panel that slides in from the right over the page. Render it inside `AnimatePresence`. */
export function SidePanel({ label, onClose, width = "sm:w-[30rem]", children }: SidePanelProps) {
  const panel = useRef<HTMLElement>(null);

  useEffect(() => {
    const opener = document.activeElement;
    panel.current?.focus();

    return () => {
      if (opener instanceof HTMLElement) opener.focus({ preventScroll: true });
    };
  }, []);

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") onClose();
    };
    window.addEventListener("keydown", onKey);

    return () => window.removeEventListener("keydown", onKey);
  }, [onClose]);

  return (
    <div className="fixed inset-0 z-[70] print:hidden">
      <motion.div
        className="absolute inset-0 bg-black/40"
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        exit={{ opacity: 0 }}
        transition={{ duration: 0.2 }}
        onClick={onClose}
      />
      <motion.aside
        ref={panel}
        tabIndex={-1}
        role="dialog"
        aria-modal="true"
        aria-label={label}
        className={cn("absolute inset-y-0 right-0 flex w-full flex-col bg-white shadow-2xl outline-none", width)}
        initial={{ x: "100%" }}
        animate={{ x: 0 }}
        exit={{ x: "100%" }}
        transition={{ duration: 0.28, ease: [0.16, 1, 0.3, 1] }}
      >
        {children}
      </motion.aside>
    </div>
  );
}
