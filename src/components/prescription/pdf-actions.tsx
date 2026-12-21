import { Download, LoaderCircle, Share2 } from "lucide-react";
import { useRef, useState, type ReactNode } from "react";
import { createPortal, flushSync } from "react-dom";
import { toast } from "sonner";
import { prescriptionPdf } from "@/lib/prescription/pdf";
import { cn } from "@/lib/utils";

interface PdfActionsProps {
  /** The file name, without ".pdf". */
  name: string;
  /** Paper size in millimetres. */
  paper: { width: number; height: number };
  /** Called on a click. Return false to stop, after telling the doctor why. */
  onStart?: () => boolean;
  /** Replaces the compact look of the writer's bottom bar. */
  buttonClass?: string;
  /** The `PrescriptionPad` to put in the file. It is only rendered while the file is being made. */
  children: ReactNode;
}

function download(file: File) {
  const url = URL.createObjectURL(file);
  const link = document.createElement("a");
  link.href = url;
  link.download = file.name;
  link.click();
  window.setTimeout(() => URL.revokeObjectURL(url), 60_000);
}

async function share(file: File) {
  if (!navigator.canShare?.({ files: [file] })) {
    download(file);
    toast.info("This browser cannot share files. The PDF was downloaded, so you can attach it in WhatsApp or email.");
    return;
  }

  try {
    await navigator.share({ files: [file], title: file.name });
  } catch (error) {
    const reason = error instanceof DOMException ? error.name : "";
    if (reason === "AbortError") return;
    /** Browsers only open the share menu shortly after a click, and making the file can take longer than that. */
    if (reason === "NotAllowedError") toast("The PDF is ready.", { duration: 30_000, action: { label: "Share", onClick: () => void share(file) } });
    else toast.error("Could not share the PDF. Download it instead.");
  }
}

export function PdfActions({ name, paper, onStart, buttonClass, children }: PdfActionsProps) {
  const [busy, setBusy] = useState<"download" | "share" | null>(null);
  const sheet = useRef<HTMLDivElement>(null);

  async function run(kind: "download" | "share") {
    if (busy || onStart?.() === false) return;
    flushSync(() => setBusy(kind));

    let file: File | null = null;
    try {
      const pad = sheet.current?.querySelector<HTMLElement>(".rx-print");
      if (!pad) throw new Error("Could not make the PDF.");
      file = new File([await prescriptionPdf(pad, paper, name)], `${name}.pdf`, { type: "application/pdf" });
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Could not make the PDF.");
    }
    setBusy(null);
    if (!file) return;
    if (kind === "download") download(file);
    else await share(file);
  }

  const iconClass = buttonClass ? undefined : "max-[102rem]:h-[18px] max-[102rem]:w-[18px]";
  const button = (kind: "download" | "share", label: string, Icon: typeof Download) => (
    <button
      type="button"
      disabled={busy !== null}
      onClick={() => void run(kind)}
      title={label}
      className={buttonClass ?? "inline-flex h-8 shrink-0 items-center gap-1.5 text-sm text-slate-600 underline-offset-4 hover:text-[#136AFB] hover:underline disabled:pointer-events-none disabled:opacity-40 max-[102rem]:w-8 max-[102rem]:justify-center max-[102rem]:rounded-md max-[102rem]:hover:bg-slate-100"}
    >
      {busy === kind ? <LoaderCircle className={cn("h-4 w-4 animate-spin", iconClass)} aria-hidden /> : <Icon className={cn("h-4 w-4", iconClass)} aria-hidden />}
      <span className={buttonClass ? undefined : "max-[102rem]:sr-only"}>{label}</span>
    </button>
  );

  return (
    <>
      {button("download", "Download PDF", Download)}
      {button("share", "Share PDF", Share2)}
      {busy
        ? createPortal(
            <div
              ref={sheet}
              aria-hidden
              inert
              className="fixed left-[-10000px] top-0 print:hidden [&_.rx-no-print]:!hidden [&_.rx-print]:![filter:none] [&_.rx-print_img]:![filter:none]"
            >
              {children}
            </div>,
            document.body,
          )
        : null}
    </>
  );
}
