import type { ReactNode } from "react";
import { Barcode, QrCode } from "lucide-react";
import type { RxCell, RxPatient, RxPatientField } from "@/types/prescription";
import {
  cellLinesOf,
  lineText,
  standaloneToken,
  type CellAlign,
  type CellBlock,
  type CellLine,
  type CellSegment,
} from "@/lib/prescription/cell-text";
import { LOGO_HEIGHT } from "@/lib/prescription/logo";
import { BarcodeImage, QrImage } from "./codes";
import type { SheetChamber, SheetDoctor } from "./sheet";

export interface PadContext {
  doctor: SheetDoctor;
  chamber: SheetChamber | null;
  number: string | null;
  reference: string | null;
  verifyUrl: string | null;
  dated: string | null;
}

export const PATIENT_FIELD_DEFS: { key: RxPatientField; label: string; width: number; sample: string }[] = [
  { key: "name", label: "Name", width: 30, sample: "Rafiqul Islam" },
  { key: "gender", label: "Gender", width: 15, sample: "Male" },
  { key: "age", label: "Age", width: 12, sample: "61" },
  { key: "weight", label: "Weight", width: 12, sample: "80 kg" },
  { key: "code", label: "Patient ID", width: 14, sample: "PT-000003" },
  { key: "phone", label: "Phone", width: 16, sample: "01913-201003" },
  { key: "bloodGroup", label: "Blood", width: 10, sample: "A+" },
  { key: "date", label: "Date", width: 20, sample: "17-09-2026" },
  { key: "number", label: "Rx No", width: 14, sample: "RX-000123" },
];

export function formatPadDate(date: string) {
  const [year, month, day] = date.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
}

export function patientFieldValue(field: RxPatientField, patient: RxPatient, date: string, number: string | null) {
  if (field === "date") return formatPadDate(date);
  if (field === "number") return number ?? "";
  if (field === "weight") return patient.weight ? `${patient.weight} kg` : "";
  if (field === "gender") return patient.gender ? patient.gender[0].toUpperCase() + patient.gender.slice(1) : "";
  return patient[field] ?? "";
}

export const HEADER_TOKENS = [
  "{doctor_name}",
  "{degrees}",
  "{specialty}",
  "{bmdc_no}",
  "{chamber_name}",
  "{chamber_address}",
  "{phone}",
  "{prescription_id}",
  "{prescription_dated}",
  "{barcode}",
  "{qrcode}",
];

export const FOOTER_TOKENS = [...HEADER_TOKENS, "{signature}"];

function filledLines(cell: RxCell, context: PadContext): CellLine[] {
  const { doctor, chamber } = context;
  const tokens: Record<string, string> = {
    "{doctor_name}": doctor.name,
    "{degrees}": doctor.degrees,
    "{specialty}": doctor.specialty,
    "{bmdc_no}": doctor.registrationNumber,
    "{chamber_name}": chamber?.name ?? "",
    "{chamber_address}": chamber ? `${chamber.address}, ${chamber.area}, ${chamber.city}` : "",
    "{phone}": chamber?.phone ?? "",
    "{prescription_id}": context.number ?? "",
    "{prescription_dated}": context.dated ?? "",
  };

  return cellLinesOf(cell).flatMap((line) => {
    if (standaloneToken(line)) return [line];
    const filled = {
      ...line,
      segments: line.segments.map((segment) => ({
        ...segment,
        text: segment.text.replace(/\{[a-z_]+\}/g, (token) => tokens[token] ?? token),
      })),
    };
    const onlyTokens = lineText(line).replace(/\{[a-z_]+\}/g, "").trim() === "";

    return onlyTokens && lineText(filled) === "" ? [] : [filled];
  });
}

function segmentNode({ text, bold, italic, underline, color }: CellSegment, index: number): ReactNode {
  let node: ReactNode = text;
  if (underline) node = <u>{node}</u>;
  if (italic) node = <i>{node}</i>;
  if (bold) node = <b>{node}</b>;

  return (
    <span key={index} style={color ? { color } : undefined}>
      {node}
    </span>
  );
}

export const isCodeCell = (cell: RxCell) => cell.type === "barcode" || cell.type === "qrcode";

interface PadCellsProps {
  cells: RxCell[];
  context: PadContext;
  signatureLine?: boolean;
  scale?: "screen" | "print";
  hideSignature?: boolean;
}

const BLOCK_STYLES: Record<CellBlock, { size: string; className: string }> = {
  h1: { size: "1.55em", className: "text-xl font-bold leading-tight text-slate-800" },
  h2: { size: "1.15em", className: "text-base font-bold text-slate-800" },
  h3: { size: "1em", className: "text-sm font-semibold text-slate-800" },
  p: { size: "0.85em", className: "text-xs text-slate-600" },
};

const BOX_ALIGN: Record<CellAlign, string> = { left: "mr-auto", center: "mx-auto", right: "ml-auto" };

const boxAlign = (align: CellAlign | undefined, fallback: CellAlign = "left") => BOX_ALIGN[align ?? fallback];

function LogoCell({ cell, print }: { cell: RxCell; print: boolean }) {
  if (cell.image) {
    return (
      <img
        src={cell.image}
        alt="Logo"
        className={boxAlign(cell.align)}
        style={{ display: "block", width: "auto", height: "auto", maxWidth: "100%", maxHeight: `${cell.imageHeight ?? LOGO_HEIGHT.initial}mm` }}
      />
    );
  }
  if (print) return null;

  return (
    <div className={`flex h-12 w-24 items-center justify-center rounded-sm bg-slate-100 text-[10px] text-slate-500 ${boxAlign(cell.align)}`}>
      No logo added
    </div>
  );
}

function CodeCell({ kind, context, print, className }: { kind: "barcode" | "qrcode"; context: PadContext; print: boolean; className: string }) {
  const value = kind === "barcode" ? context.reference : context.verifyUrl;
  if (value) return kind === "barcode" ? <BarcodeImage value={value} className={className} /> : <QrImage value={value} className={className} />;
  if (print) return null;
  const Icon = kind === "barcode" ? Barcode : QrCode;

  return (
    <div className={`flex h-10 w-36 items-center justify-center gap-1.5 rounded-sm bg-slate-100 text-slate-500 ${className}`}>
      <Icon className="h-4 w-4 shrink-0" /> <span className="text-[10px]">{kind === "barcode" ? "Barcode" : "QR code"}</span>
    </div>
  );
}

export function PadCells({ cells, context, signatureLine = true, scale = "screen", hideSignature = false }: PadCellsProps) {
  const print = scale === "print";

  return (
    <div className="flex w-full">
      {cells
        .filter((cell) => cell.width > 0)
        .map((cell, index) => (
          <div
            key={index}
            style={{ width: `${cell.width}%`, minWidth: isCodeCell(cell) ? "max-content" : undefined, textAlign: cell.align }}
            className="px-2 first:pl-0 last:pr-0"
          >
            {cell.type === "image" ? (
              <LogoCell cell={cell} print={print} />
            ) : cell.type === "barcode" || cell.type === "qrcode" ? (
              <CodeCell kind={cell.type} context={context} print={print} className={boxAlign(cell.align)} />
            ) : (
              filledLines(cell, context).map((line, lineIndex) =>
                standaloneToken(line) === "{signature}" ? (
                  hideSignature ? null : (
                  <div
                    key={lineIndex}
                    className={`${boxAlign(line.align, "right")} mt-8 w-44 pt-1 text-center text-sm text-slate-800 ${signatureLine ? "border-t border-slate-600" : ""}`}
                  >
                    {context.doctor.name}
                  </div>
                  )
                ) : standaloneToken(line) ? (
                  <CodeCell
                    key={lineIndex}
                    kind={standaloneToken(line) === "{barcode}" ? "barcode" : "qrcode"}
                    context={context}
                    print={print}
                    className={boxAlign(line.align ?? cell.align)}
                  />
                ) : (
                  <p
                    key={lineIndex}
                    style={{
                      fontSize: print ? BLOCK_STYLES[line.block].size : undefined,
                      textAlign: line.align,
                      paddingLeft: line.depth ? `${line.depth * 1.2}em` : undefined,
                    }}
                    className={BLOCK_STYLES[line.block].className}
                  >
                    {line.marker ? (
                      <span className="inline-block min-w-[1.2em] pr-[0.3em]" style={{ marginLeft: "-1.2em" }}>
                        {line.marker}
                      </span>
                    ) : null}
                    {line.segments.map(segmentNode)}
                  </p>
                ),
              )
            )}
          </div>
        ))}
    </div>
  );
}
