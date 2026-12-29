import type { Chamber } from "@/types/doctor";
import type { RxPaper, RxPrintLayout } from "@/types/prescription";
import { signatureAlign } from "@/lib/prescription/cell-text";
import { PadCells, type PadContext } from "./cells";

export interface SheetDoctor {
  name: string;
  degrees: string;
  specialty: string;
  registrationNumber: string;
  signature?: string | null;
}

export type SheetChamber = Pick<Chamber, "name" | "address" | "area" | "city" | "phone" | "letterhead">;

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

export const isOwnPad = (print: Pick<RxPrintLayout, "showHeader">) => !print.showHeader;

/** For a file or the patient's copy. Neither has pre-printed paper behind it, so the header and footer are always included. */
export const withoutOwnPad = (print: RxPrintLayout): RxPrintLayout => ({ ...print, showHeader: true, showFooter: true });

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
  if (chamber?.letterhead) return <LetterheadHeader letterhead={chamber.letterhead} doctor={doctor} />;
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

/**
 * An organization's letterhead in place of the doctor's own header: the organization on the left, the doctor on the right.
 * It sits in the same header slot, so it repeats on every printed page like the doctor's own header.
 */
export function LetterheadHeader({ letterhead, doctor }: { letterhead: NonNullable<Chamber["letterhead"]>; doctor: SheetDoctor }) {
  return (
    <header className="flex items-start justify-between gap-[2em] pb-[0.9em]" style={{ borderBottom: `1px solid ${RULE}`, marginBottom: "0.6em" }}>
      <div className="flex items-start gap-[0.8em]">
        {letterhead.logo ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img src={letterhead.logo} alt="" style={{ height: "3.6em", width: "auto" }} className="object-contain" />
        ) : null}
        <div>
          <p style={{ color: ACCENT, fontSize: "1.45em" }} className="font-bold leading-tight">
            {letterhead.name}
          </p>
          {letterhead.subtitle ? <p className="font-medium">{letterhead.subtitle}</p> : null}
          {letterhead.address ? <p style={{ color: MUTED }}>{letterhead.address}</p> : null}
          {letterhead.phone || letterhead.email ? <p style={{ color: MUTED }}>{[letterhead.phone, letterhead.email].filter(Boolean).join(" · ")}</p> : null}
        </div>
      </div>
      <div className="text-right">
        <p className="font-bold" style={{ fontSize: "1.15em" }}>
          {doctor.name}
        </p>
        <p className="font-medium">{doctor.degrees}</p>
        <p style={{ color: MUTED }}>{doctor.specialty} specialist</p>
        <p style={{ color: MUTED, fontSize: "0.85em" }}>BMDC Reg. No. {doctor.registrationNumber}</p>
      </div>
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
    const signature = signatureAlign(print.footerCells);

    return (
      <footer className="mt-[1.5em]">
        {signature ? (
          <div style={{ justifyContent: signature }} className="flex pb-[0.8em]">
            <SignedName doctor={context.doctor} line={signatureLine} />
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

function SignedName({ doctor, line }: { doctor: SheetDoctor; line: boolean }) {
  return (
    <div data-rx-keep className="min-w-[13em] text-center">
      {doctor.signature ? (
        <img src={doctor.signature} alt="" style={{ maxHeight: "14mm", maxWidth: "50mm" }} className="mx-auto block object-contain" />
      ) : null}
      <p style={{ borderTop: line ? `1px solid ${INK}` : undefined, color: INK }} className="pt-[0.3em] font-medium">
        {doctor.name}
      </p>
    </div>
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
    <div className={doctor.signature ? "mt-auto flex justify-end pt-[1em]" : "mt-auto flex justify-end pt-[3em]"}>
      <SignedName doctor={doctor} line={line} />
    </div>
  );
}
