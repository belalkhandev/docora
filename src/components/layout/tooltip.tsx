"use client";

import { useState, type ReactNode } from "react";

interface TooltipProps {
  label: string;
  enabled?: boolean;
  children: ReactNode;
}

export function Tooltip({ label, enabled = true, children }: TooltipProps) {
  const [position, setPosition] = useState<{ top: number; left: number } | null>(null);

  if (!enabled) return children;

  function show(element: HTMLElement) {
    const rect = element.getBoundingClientRect();
    setPosition({ top: rect.top + rect.height / 2, left: rect.right + 12 });
  }

  return (
    <div
      className="flex justify-center"
      onMouseEnter={(event) => show(event.currentTarget)}
      onMouseLeave={() => setPosition(null)}
      onFocus={(event) => show(event.currentTarget)}
      onBlur={() => setPosition(null)}
      onClick={() => setPosition(null)}
    >
      {children}
      {position ? (
        <span
          role="tooltip"
          style={{ top: position.top, left: position.left }}
          className="pointer-events-none fixed z-[60] -translate-y-1/2 whitespace-nowrap rounded-md bg-[#0b0d12] px-2.5 py-1.5 text-xs font-medium text-white shadow-lg ring-1 ring-white/15"
        >
          {label}
        </span>
      ) : null}
    </div>
  );
}
