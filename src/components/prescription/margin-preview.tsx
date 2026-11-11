"use client";

import { useLayoutEffect, useRef, useState } from "react";
import { cn } from "@/lib/utils";

type Side = "top" | "right" | "bottom" | "left";

interface MarginPreviewProps {
  width: number;
  height: number;
  margins: Record<Side, number>;
  active: Side | null;
  reservedTop?: number;
  reservedBottom?: number;
}

const inches = (mm: number) => Math.round((mm / 25.4) * 100) / 100;

export function MarginPreview({ width, height, margins, active, reservedTop, reservedBottom }: MarginPreviewProps) {
  const box = useRef<HTMLDivElement>(null);
  const [room, setRoom] = useState({ width: 0, height: 0 });

  useLayoutEffect(() => {
    const element = box.current;
    if (!element) return;

    const measure = () => setRoom({ width: element.clientWidth, height: element.clientHeight });
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(element);

    return () => observer.disconnect();
  }, []);

  const scale = Math.max(0, Math.min((room.width - 120) / width, (room.height - 40) / height));
  const pageWidth = width * scale;
  const pageHeight = height * scale;
  const px = (side: Side) => Math.max(margins[side] > 0 ? 6 : 0, margins[side] * scale);

  const tone = (side: Side) => (active === side ? "border-[#136AFB]" : "border-slate-300");
  const badge = (side: Side) =>
    cn(
      "absolute z-10 rounded px-2 py-1 text-xs font-medium tabular-nums text-white",
      active === side ? "bg-[#136AFB]" : "bg-slate-400",
    );

  return (
    <div className="flex h-full min-h-[560px] flex-col rounded-lg bg-slate-100 p-4">
      <p className="mb-2 text-center text-xs text-slate-700">Total width: {inches(width)} in</p>
      <div ref={box} className="relative flex flex-1 items-center justify-center">
        {scale > 0 ? (
          <div className="relative bg-white shadow" style={{ width: pageWidth, height: pageHeight }}>
            <div
              className={cn("absolute inset-x-0 top-0 border-b border-dotted", tone("top"))}
              style={{ height: px("top") }}
            >
              <span className={badge("top")} style={{ left: "50%", bottom: -12, transform: "translateX(-50%)" }}>
                {inches(margins.top)}
              </span>
            </div>
            <div
              className={cn("absolute inset-x-0 bottom-0 border-t border-dotted", tone("bottom"))}
              style={{ height: px("bottom") }}
            >
              <span className={badge("bottom")} style={{ left: "50%", top: -12, transform: "translateX(-50%)" }}>
                {inches(margins.bottom)}
              </span>
            </div>
            <div
              className={cn("absolute inset-y-0 left-0 border-r border-dotted", tone("left"))}
              style={{ width: px("left") }}
            >
              <span className={badge("left")} style={{ top: "50%", right: -22, transform: "translateY(-50%)" }}>
                {inches(margins.left)}
              </span>
            </div>
            <div
              className={cn("absolute inset-y-0 right-0 border-l border-dotted", tone("right"))}
              style={{ width: px("right") }}
            >
              <span className={badge("right")} style={{ top: "50%", left: -22, transform: "translateY(-50%)" }}>
                {inches(margins.right)}
              </span>
            </div>
            <div
              className="absolute space-y-3 overflow-hidden"
              style={{ left: px("left") + 12, right: px("right") + 12, top: px("top") + 12, bottom: px("bottom") + 12 }}
            >
              {reservedTop ? (
                <div
                  className="flex items-center justify-center rounded-sm border border-dashed border-slate-300 bg-[repeating-linear-gradient(135deg,#f1f5f9_0,#f1f5f9_6px,#fff_6px,#fff_12px)] text-[11px] text-slate-500"
                  style={{ height: Math.max(24, reservedTop * scale) }}
                >
                  Your pad&apos;s printed header
                </div>
              ) : (
                <div className="flex justify-between gap-3 opacity-60">
                  <div className="h-3 w-1/3 bg-slate-300" />
                  <div className="h-3 w-1/4 bg-slate-300" />
                </div>
              )}
              <div className="space-y-2 opacity-60">
                <div className="h-px bg-slate-300" />
                <div className="flex gap-3">
                  <div className="w-1/3 space-y-2 border-r border-slate-200 pr-2">
                    {[1, 2, 3, 4, 5, 6].map((line) => (
                      <div key={line} className="h-2 bg-slate-200" />
                    ))}
                  </div>
                  <div className="flex-1 space-y-2">
                    {[1, 2, 3, 4, 5, 6, 7].map((line) => (
                      <div key={line} className="h-2 bg-slate-200" />
                    ))}
                  </div>
                </div>
              </div>
              {reservedBottom ? (
                <div
                  className="absolute inset-x-0 bottom-0 flex items-center justify-center rounded-sm border border-dashed border-slate-300 bg-[repeating-linear-gradient(135deg,#f1f5f9_0,#f1f5f9_6px,#fff_6px,#fff_12px)] text-[11px] text-slate-500"
                  style={{ height: Math.max(24, reservedBottom * scale) }}
                >
                  Your pad&apos;s printed footer
                </div>
              ) : null}
            </div>
          </div>
        ) : null}
      </div>
      <p className="mt-2 text-center text-xs text-slate-700">Total height: {inches(height)} in</p>
    </div>
  );
}
