import type { ReactNode } from "react";
import { Barcode } from "lucide-react";
import type { RxCell, RxPatient, RxPatientField } from "@/types/prescription";
import type { SheetChamber, SheetDoctor } from "./sheet";

export interface PadContext {
  doctor: SheetDoctor;
  chamber: SheetChamber | null;
  number: string | null;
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
];

export const FOOTER_TOKENS = [...HEADER_TOKENS, "{signature}"];

export function cellLines(content: string | null | undefined, context: PadContext): string[] {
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

  return (content ?? "").split(/\r?\n/).flatMap((line) => {
    if (line.trim() === "{signature}" || line.trim() === "{barcode}") return [line.trim()];
    const filled = line.replace(/\{[a-z_]+\}/g, (token) => tokens[token] ?? token).trim();
    const onlyTokens = line.replace(/\{[a-z_]+\}/g, "").trim() === "";

    return onlyTokens && filled === "" ? [] : [filled];
  });
}

export function formatInline(line: string): ReactNode[] {
  return line
    .split(/(\*\*.+?\*\*|\*.+?\*|~.+?~)/g)
    .filter(Boolean)
    .map((part, index) => {
      if (part.startsWith("**") && part.endsWith("**")) return <b key={index}>{part.slice(2, -2)}</b>;
      if (part.startsWith("*") && part.endsWith("*")) return <i key={index}>{part.slice(1, -1)}</i>;
      if (part.startsWith("~") && part.endsWith("~")) return <u key={index}>{part.slice(1, -1)}</u>;
      return part;
    });
}

export function BarcodePlaceholder() {
  return (
    <div className="flex h-10 w-28 items-center justify-center gap-1 rounded-sm bg-slate-100 text-slate-400">
      <Barcode className="h-4 w-4" /> <span className="text-[10px]">Barcode</span>
    </div>
  );
}

interface PadCellsProps {
  cells: RxCell[];
  context: PadContext;
  signatureLine?: boolean;
  scale?: "screen" | "print";
  hideSignature?: boolean;
}

export function hasSignatureCell(cells: RxCell[]) {
  return cells.some((cell) => cell.type !== "image" && cell.type !== "barcode" && /^\s*\{signature\}\s*$/m.test(cell.content ?? ""));
}

export function PadCells({ cells, context, signatureLine = true, scale = "screen", hideSignature = false }: PadCellsProps) {
  const print = scale === "print";
  const first = print ? { fontSize: "1.15em" } : undefined;
  const rest = print ? { fontSize: "0.85em" } : undefined;

  return (
    <div className="flex w-full">
      {cells
        .filter((cell) => cell.width > 0)
        .map((cell, index) => (
          <div
            key={index}
            style={{ width: `${cell.width}%`, textAlign: cell.align }}
            className="px-2 first:pl-0 last:pr-0"
          >
            {cell.type === "image" ? (
              <div className="flex h-12 w-20 items-center justify-center rounded-sm bg-slate-100 text-[10px] text-slate-400">
                Logo
              </div>
            ) : cell.type === "barcode" ? (
              <BarcodePlaceholder />
            ) : (
              cellLines(cell.content, context).map((line, lineIndex) =>
                line === "{signature}" ? (
                  hideSignature ? null : (
                  <div
                    key={lineIndex}
                    className={`ml-auto mt-8 w-44 pt-1 text-center text-sm text-slate-800 ${signatureLine ? "border-t border-slate-600" : ""}`}
                  >
                    {context.doctor.name}
                  </div>
                  )
                ) : line === "{barcode}" ? (
                  <BarcodePlaceholder key={lineIndex} />
                ) : (
                  <p
                    key={lineIndex}
                    style={lineIndex === 0 ? first : rest}
                    className={lineIndex === 0 ? "text-base font-bold text-slate-800" : "text-xs text-slate-600"}
                  >
                    {formatInline(line)}
                  </p>
                ),
              )
            )}
          </div>
        ))}
    </div>
  );
}
