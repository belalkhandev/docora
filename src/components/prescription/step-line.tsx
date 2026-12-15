import { Fragment, type CSSProperties } from "react";
import type { RxMedicineStep } from "@/types/prescription";
import { cn } from "@/lib/utils";

/**
 * The three grid tracks a dose line occupies: frequency + dashes, instruction + dashes, duration.
 *
 * A medicine list puts these tracks in its `grid-template-columns`, and every row down to the dose line
 * uses `grid-template-columns: subgrid`, so all lines of the list share the same columns:
 *
 *   0+1+0 ---- After meal  ---- 7 days
 *   1+0+1 ---- Before meal ---- 14 days
 *
 * This is plain CSS, so it also aligns where the list is hidden until print (`hidden print:block`),
 * where nothing can be measured with JavaScript.
 */
export const RX_STEP_TRACKS = "auto auto auto";

/**
 * One dose line of a medicine. It must sit in a subgrid that starts with RX_STEP_TRACKS.
 * Each part keeps its column even when an earlier part is blank: the dashes run through the blank column.
 * Sizes are in em so the line scales with the sheet or pad font size.
 */
export function RxStepLine({
  step,
  className,
  style,
}: {
  step: RxMedicineStep;
  className?: string;
  style?: CSSProperties;
}) {
  const parts = [
    { key: "frequency", text: (step.frequency ?? "").trim(), textClass: "whitespace-nowrap" },
    { key: "instruction", text: (step.instruction ?? "").trim(), textClass: "max-w-[12em]" },
    { key: "duration", text: (step.duration ?? "").trim(), textClass: "whitespace-nowrap" },
  ];
  const last = parts.reduce((found, part, index) => (part.text ? index : found), -1);

  if (last === -1) {
    return null;
  }

  return (
    <p className={cn("col-span-3 col-start-1 grid grid-cols-subgrid items-center", className)} style={style}>
      {parts.slice(0, last + 1).map((part, index) => (
        <Fragment key={part.key}>
          {index > 0 && part.text ? <span className="sr-only"> - </span> : null}
          <span className="flex items-center">
            {part.text ? <span className={part.textClass}>{part.text}</span> : null}
            {index < last ? (
              <span
                aria-hidden="true"
                className={cn(
                  "h-0 min-w-[2em] flex-1 border-b border-dashed border-current opacity-40",
                  part.text ? "mx-[0.4em]" : "mr-[0.4em]",
                )}
              />
            ) : null}
          </span>
        </Fragment>
      ))}
    </p>
  );
}
