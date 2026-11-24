import { Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import { useEffect, useMemo, useRef, useState } from "react";
import { PortalLayout } from "@/components/portal/portal-layout";
import { PrescriptionPad } from "@/components/prescription/pad";
import { paperDims, type SheetDoctor } from "@/components/prescription/sheet";
import { camel } from "@/lib/api/client";
import { mapChamber } from "@/lib/map";
import { formatDay } from "@/lib/portal";
import { completeContent } from "@/lib/prescription/content";
import { normalizeContent } from "@/lib/prescription/custom-sections";
import type { RxContent, RxPatient, RxSettings } from "@/types/prescription";

interface SheetProps {
  phone: string;
  sheet: {
    doctor: SheetDoctor;
    chamber: Parameters<typeof mapChamber>[0] | null;
    settings: Pick<RxSettings, "layout" | "print">;
    patient: unknown;
    document: { number: string | null; date: string; content: unknown };
  };
}

const MM_TO_PX = 96 / 25.4;

export default function Prescription({ phone, sheet }: SheetProps) {
  const frame = useRef<HTMLDivElement>(null);
  const [zoom, setZoom] = useState(1);
  const { layout, print } = sheet.settings;
  const content = useMemo(() => normalizeContent(completeContent(camel<RxContent>(sheet.document.content))), [sheet.document.content]);
  const patient = useMemo(() => camel<RxPatient>(sheet.patient), [sheet.patient]);
  const chamber = useMemo(() => (sheet.chamber ? mapChamber(sheet.chamber) : null), [sheet.chamber]);
  const paper = paperDims(print).width * MM_TO_PX;

  useEffect(() => {
    const element = frame.current;
    if (!element) return;

    const fit = () => setZoom(Math.min(1, (element.clientWidth - 24) / paper));
    const actual = () => setZoom(1);
    fit();
    const observer = new ResizeObserver(fit);
    observer.observe(element);
    window.addEventListener("beforeprint", actual);
    window.addEventListener("afterprint", fit);

    return () => {
      observer.disconnect();
      window.removeEventListener("beforeprint", actual);
      window.removeEventListener("afterprint", fit);
    };
  }, [paper]);

  return (
    <PortalLayout title={sheet.document.number ?? "Prescription"} phone={phone} active="prescriptions">
      <Link href="/patient/prescriptions" className="inline-flex items-center gap-1.5 py-2 text-sm font-semibold text-slate-600 hover:text-slate-900">
        <ArrowLeft className="h-4 w-4" aria-hidden />
        Back to prescriptions
      </Link>

      <div className="mt-3 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-extrabold leading-tight tracking-tight md:text-[28px]">Prescription from {formatDay(sheet.document.date)}</h1>
          <p className="mt-1.5 text-[15px] text-slate-600">
            {[sheet.doctor.name, patient.name, sheet.document.number].filter(Boolean).join(" · ")}
          </p>
        </div>
        <button type="button" onClick={() => window.print()} className="h-11 rounded-xl bg-[#0A5BD3] px-5 text-sm font-bold text-white hover:bg-[#08439B]">
          Print or save as PDF
        </button>
      </div>

      <div ref={frame} className="mt-6 flex justify-center overflow-hidden rounded-[20px] bg-[#E7ECF5] px-3 py-6 md:py-10 print:bg-transparent print:p-0">
        <div className="rx-portal shadow-[0_2px_4px_rgba(15,23,42,0.06),0_24px_48px_rgba(15,23,42,0.14)] [&_.rx-no-print]:!hidden">
          <PrescriptionPad
            doctor={sheet.doctor}
            chamber={chamber}
            layout={layout}
            print={print}
            patient={patient}
            date={sheet.document.date}
            number={sheet.document.number}
            content={content}
            zoom={zoom}
          />
        </div>
      </div>
    </PortalLayout>
  );
}
