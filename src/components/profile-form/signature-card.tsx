import { useRef, useTransition } from "react";
import { useRouter } from "next/navigation";
import { LoaderCircle, PenLine, Trash2, Upload } from "lucide-react";
import { toast } from "sonner";
import { removeSignature, uploadSignature } from "@/actions/doctors";
import { Button } from "@/components/ui/button";
import type { ActionResult } from "@/types/api";

const MAX_FILE_BYTES = 4 * 1024 * 1024;

export function SignatureCard({ signature }: { signature: string | null }) {
  const router = useRouter();
  const input = useRef<HTMLInputElement>(null);
  const [isPending, startTransition] = useTransition();

  function run(task: () => Promise<ActionResult>) {
    startTransition(async () => {
      const result = await task();
      if (result.ok) {
        toast.success(result.message);
        router.refresh();
      } else {
        toast.error(Object.values(result.fieldErrors)[0] ?? result.message);
      }
    });
  }

  function choose(file: File | undefined) {
    if (!file) return;
    if (!file.type.startsWith("image/") || file.size > MAX_FILE_BYTES) {
      toast.error("Choose an image under 4 MB.");
      return;
    }
    run(() => uploadSignature(file));
  }

  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-5">
      <p className="text-sm font-semibold text-slate-800">Signature</p>
      <p className="mt-1 text-xs text-slate-500">Prints above your name on saved prescriptions. A PNG with a clear background looks best.</p>
      <div className="mt-4 flex h-28 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white p-3">
        {signature ? (
          <img src={signature} alt="Your signature" className="max-h-full max-w-full object-contain" />
        ) : (
          <span className="flex flex-col items-center gap-1.5 text-xs text-slate-400">
            <PenLine className="h-5 w-5" />
            No signature added
          </span>
        )}
      </div>
      <div className="mt-4 flex flex-wrap items-center gap-2">
        <Button type="button" variant="secondary" size="sm" disabled={isPending} onClick={() => input.current?.click()}>
          {isPending ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <Upload className="h-4 w-4" />}
          {signature ? "Replace" : "Upload signature"}
        </Button>
        {signature ? (
          <Button type="button" variant="ghost" size="sm" disabled={isPending} onClick={() => run(removeSignature)}>
            <Trash2 className="h-4 w-4" />
            Remove
          </Button>
        ) : null}
      </div>
      <input
        ref={input}
        type="file"
        accept="image/png,image/jpeg,image/webp"
        className="hidden"
        onChange={(event) => {
          const file = event.target.files?.[0];
          event.target.value = "";
          choose(file);
        }}
      />
    </div>
  );
}
