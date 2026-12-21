import type { CSSProperties } from "react";
import type { RxPatientSides, RxSectionPart, RxSectionStyle, RxSpacingGroup } from "@/types/prescription";

export type RxSide = keyof RxPatientSides;

export const SECTION_SIDES: readonly RxSide[] = ["top", "right", "bottom", "left"];
export const MAX_SECTION_SPACE = 1.5;

export const spaceOf = (style: RxSectionStyle, part: RxSectionPart, group: RxSpacingGroup, side: RxSide): number | null =>
  style.spacing?.[part]?.[group]?.[side] ?? null;

export const sectionMargin = (style: RxSectionStyle, side: RxSide): number =>
  spaceOf(style, "section", "margin", side) ?? (side === "bottom" ? style.gap / 96 : 0);

/** Only the sides the doctor has set, so every other side keeps its normal space. */
export function spacingStyle(style: RxSectionStyle, part: RxSectionPart): CSSProperties {
  const css: Record<string, string> = {};

  for (const group of ["margin", "padding"] as const) {
    for (const side of SECTION_SIDES) {
      const inches = spaceOf(style, part, group, side);
      if (inches !== null) css[`${group}${side[0].toUpperCase()}${side.slice(1)}`] = `${inches}in`;
    }
  }

  return css;
}

export function withSpace(
  style: RxSectionStyle,
  part: RxSectionPart,
  group: RxSpacingGroup,
  side: RxSide,
  inches: number | null,
): RxSectionStyle {
  const sides = { ...style.spacing?.[part]?.[group] };
  if (inches === null) delete sides[side];
  else sides[side] = inches;

  const box = { ...style.spacing?.[part], [group]: sides };
  if (Object.keys(sides).length === 0) delete box[group];

  const spacing = { ...style.spacing, [part]: box };
  if (Object.keys(box).length === 0) delete spacing[part];

  return { ...style, spacing: Object.keys(spacing).length > 0 ? spacing : undefined };
}
