import type { Chamber } from "@/types/doctor";
import type { RxPaper, RxPrintLayout } from "@/types/prescription";
import { PadCells, hasSignatureCell, type PadContext } from "./cells";

export interface SheetDoctor {
  name: string;
  degrees: string;
  specialty: string;
  registrationNumber: string;
}

export type SheetChamber = Pick<Chamber, "name" | "address" | "area" | "city" | "phone">;

export const PAPER_SIZES: Record<RxPaper, { width: number; height: number }> = {
  A4: { width: 210, height: 297 },
  A5: { width: 148, height: 210 },
  Letter: { width: 216, height: 279 },
  "Half Letter": { width: 140, height: 216 },
  Legal: { width: 216, height: 356 },
  B5: { width: 176, height: 250 },
  A6: { width: 105, height: 148 },
  Executive: { width: 184, height: 267 },
};

export function paperDims(print: Pick<RxPrintLayout, "paper">) {
  return PAPER_SIZES[print.paper];
}

export const INK = "#0f172a";
export const MUTED = "#475569";
export const RULE = "#cbd5e1";
export const ACCENT = "#0066d1";

export function SheetHeader({
  doctor,
  chamber,
  print,
  context,
}: {
  doctor: SheetDoctor;
  chamber: SheetChamber | null;
  print: RxPrintLayout;
  context: PadContext;
}) {
  if (!print.showHeader) return <div style={{ height: `${print.headerSpace}mm` }} />;
  // eslint-disable-next-line @next/next/no-img-element
  if (print.headerBanner) return <img src={print.headerBanner} alt="" className="block h-auto w-full" />;
  if (print.headerCells.length > 0) {
    return (
      <header className="pb-[0.9em]">
        <PadCells cells={print.headerCells} context={context} scale="print" />
      </header>
    );
  }

  return (
    <header className="flex items-start justify-between gap-[2em] pb-[0.9em]">
      <div>
        <p style={{ color: ACCENT, fontSize: "1.55em" }} className="font-bold leading-tight">
          {doctor.name}
        </p>
        <p className="mt-[0.2em] font-medium">{doctor.degrees}</p>
        <p style={{ color: MUTED }}>{doctor.specialty} specialist</p>
        <p style={{ color: MUTED, fontSize: "0.85em" }}>BMDC Reg. No. {doctor.registrationNumber}</p>
      </div>
      {chamber ? (
        <div className="text-right">
          <p className="font-bold" style={{ fontSize: "1.1em" }}>
            {chamber.name}
          </p>
          <p style={{ color: MUTED }}>{chamber.address}</p>
          <p style={{ color: MUTED }}>
            {chamber.area}, {chamber.city}
          </p>
          <p style={{ color: MUTED }}>{chamber.phone}</p>
        </div>
      ) : null}
    </header>
  );
}

export function FooterSpace({ print }: { print: Pick<RxPrintLayout, "footerSpace"> }) {
  const space = print.footerSpace ?? 0;

  return space > 0 ? <div style={{ height: `${space}mm` }} /> : null;
}

export function SheetFooter({
  print,
  context,
  signatureLine = true,
}: {
  print: RxPrintLayout;
  context: PadContext;
  signatureLine?: boolean;
}) {
  if (!print.showFooter) return <FooterSpace print={print} />;
  // eslint-disable-next-line @next/next/no-img-element
  if (print.footerBanner) return <img src={print.footerBanner} alt="" className="mt-[1.5em] block h-auto w-full" />;
  if (print.footerCells.length > 0) {
    return (
      <footer className="mt-[1.5em]">
        {hasSignatureCell(print.footerCells) ? (
          <div className="flex justify-end pb-[0.8em]">
            <p
              style={{ borderTop: signatureLine ? `1px solid ${INK}` : undefined, color: INK }}
              className="min-w-[13em] pt-[0.3em] text-center font-medium"
            >
              {context.doctor.name}
            </p>
          </div>
        ) : null}
        <PadCells cells={print.footerCells} context={context} signatureLine={signatureLine} scale="print" hideSignature />
      </footer>
    );
  }

  return (
    <footer
      style={{ borderTop: `1px solid ${RULE}`, fontSize: "0.85em", color: MUTED, textAlign: "center" }}
      className="mt-[1.5em] pt-[0.7em]"
    >
      <p>{print.footerText}</p>
    </footer>
  );
}

export function SheetSignature({
  doctor,
  print,
  line = true,
}: {
  doctor: SheetDoctor;
  print: RxPrintLayout;
  line?: boolean;
}) {
  if (!print.showSignature) return null;

  return (
    <div className="mt-auto flex justify-end pt-[3em]">
      <p
        style={{ borderTop: line ? `1px solid ${INK}` : undefined, color: INK }}
        className="min-w-[13em] pt-[0.3em] text-center font-medium"
      >
        {doctor.name}
      </p>
    </div>
  );
}
