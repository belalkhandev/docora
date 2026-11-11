"use client";

import { cn } from "@/lib/utils";
import type { LengthUnit } from "@/lib/prescription/units";
import { LengthField } from "./length-field";

type Side = "top" | "right" | "bottom" | "left";

interface MarginBoxProps {
  paperWidth: number;
  paperHeight: number;
  margins: Record<Side, number>;
  unit: LengthUnit;
  active: Side | null;
  onFocus: (side: Side) => void;
  onBlur: () => void;
  onChange: (side: Side, inches: number | null) => void;
}

const PAGE_WIDTH = 150;
const MAX_PAGE_HEIGHT = 210;
const MAX_MM = 40;

function SideInput({
  side,
  value,
  unit,
  active,
  onFocus,
  onBlur,
  onChange,
}: {
  side: Side;
  value: number;
  unit: LengthUnit;
  active: boolean;
  onFocus: () => void;
  onBlur: () => void;
  onChange: (inches: number | null) => void;
}) {
  return (
    <div onFocus={onFocus} onBlur={onBlur} className="w-28">
      <label className={cn("block text-center text-sm font-medium capitalize", active ? "text-[#136AFB]" : "text-slate-700")}>
        {side}
        <LengthField
          value={value / 25.4}
          onChange={onChange}
          unit={unit}
          max={MAX_MM / 25.4}
          ariaLabel={`${side} margin`}
          className={cn("mt-1.5 rounded-md", active && "ring-2 ring-[#136AFB]")}
        />
      </label>
    </div>
  );
}

export function MarginBox({ paperWidth, paperHeight, margins, unit, active, onFocus, onBlur, onChange }: MarginBoxProps) {
  const height = Math.min(MAX_PAGE_HEIGHT, (PAGE_WIDTH * paperHeight) / paperWidth);
  const width = height === MAX_PAGE_HEIGHT ? (MAX_PAGE_HEIGHT * paperWidth) / paperHeight : PAGE_WIDTH;
  const scale = width / paperWidth;
  const band = (side: Side) => Math.min(width / 2 - 8, Math.max(margins[side] > 0 ? 5 : 0, margins[side] * scale * 1.6));
  const tone = (side: Side) => (active === side ? "bg-[#136AFB]/35" : "bg-sky-100");

  const input = (side: Side) => (
    <SideInput
      side={side}
      value={margins[side]}
      unit={unit}
      active={active === side}
      onFocus={() => onFocus(side)}
      onBlur={onBlur}
      onChange={(inches) => onChange(side, inches)}
    />
  );

  return (
    <div className="mx-auto grid w-fit grid-cols-[auto_auto_auto] items-center gap-x-5 gap-y-4 rounded-xl bg-slate-50 px-6 py-5">
      <div className="col-start-2 row-start-1 flex justify-center">{input("top")}</div>
      <div className="col-start-1 row-start-2">{input("left")}</div>

      <div className="col-start-2 row-start-2 flex justify-center">
        <div className="relative bg-white shadow-md ring-1 ring-slate-300" style={{ width, height }}>
          <div className={cn("absolute inset-x-0 top-0 transition-colors", tone("top"))} style={{ height: band("top") }} />
          <div className={cn("absolute inset-x-0 bottom-0 transition-colors", tone("bottom"))} style={{ height: band("bottom") }} />
          <div
            className={cn("absolute left-0 transition-colors", tone("left"))}
            style={{ width: band("left"), top: band("top"), bottom: band("bottom") }}
          />
          <div
            className={cn("absolute right-0 transition-colors", tone("right"))}
            style={{ width: band("right"), top: band("top"), bottom: band("bottom") }}
          />
          <div
            className="absolute flex flex-col gap-1.5 overflow-hidden border border-dashed border-[#136AFB]/60 p-2"
            style={{ left: band("left"), right: band("right"), top: band("top"), bottom: band("bottom") }}
          >
            <div className="flex justify-between gap-2">
              <div className="h-1.5 w-1/3 rounded-sm bg-slate-300" />
              <div className="h-1.5 w-1/4 rounded-sm bg-slate-300" />
            </div>
            <div className="h-px bg-slate-200" />
            {[1, 2, 3, 4, 5, 6].map((line) => (
              <div key={line} className={cn("h-1 rounded-sm bg-slate-200", line % 3 === 0 ? "w-2/3" : "w-full")} />
            ))}
          </div>
        </div>
      </div>

      <div className="col-start-3 row-start-2">{input("right")}</div>
      <div className="col-start-2 row-start-3 flex justify-center">{input("bottom")}</div>
    </div>
  );
}
