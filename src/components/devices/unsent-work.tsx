import { usePage } from "@inertiajs/react";
import { useEffect, useState } from "react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Modal } from "@/components/ui/modal";
import { endOffline, forgetOffline, type UnsentWork as Work } from "@/lib/end-offline";

/** Ends the offline use of a browser that once had it, and shows what the server would not take from it. */
export function UnsentWork() {
  const { impersonating } = usePage<{ impersonating: unknown }>().props;
  const [rows, setRows] = useState<Work[]>([]);
  const [isOpen, setOpen] = useState(true);
  const [isBusy, setBusy] = useState(false);

  useEffect(() => {
    if (!impersonating) void endOffline().then(setRows, (error) => console.error(error));
  }, [impersonating]);

  async function forget() {
    setBusy(true);
    try {
      await forgetOffline();
      setRows([]);
    } catch {
      toast.error("That did not work. Try again.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <Modal
      open={isOpen && rows.length > 0}
      onClose={() => setOpen(false)}
      title="Some work was not saved in Docora"
      description="The website now always needs the internet. This work was done without it on this computer, and the server did not accept it. Enter what you still need again, then delete it from here."
      className="max-w-xl"
      footer={
        <div className="flex flex-wrap justify-end gap-3">
          <Button variant="secondary" onClick={() => setOpen(false)}>
            Not now
          </Button>
          <Button variant="destructive" disabled={isBusy} onClick={() => void forget()}>
            Delete from this computer
          </Button>
        </div>
      }
    >
      <ul className="max-h-[50vh] space-y-3 overflow-y-auto px-6 py-5 sm:px-8">
        {rows.map((row) => (
          <li key={row.seq} className="rounded-lg border border-slate-200 p-4">
            <p className="text-sm font-semibold text-slate-900">{row.title}</p>
            {row.message ? <p className="mt-0.5 text-sm text-rose-700">{row.message}</p> : null}
            {row.parts.length > 0 ? (
              <dl className="mt-3 space-y-2 text-sm">
                {row.parts.map((part) => (
                  <div key={part.label}>
                    <dt className="text-xs font-medium text-slate-500">{part.label}</dt>
                    <dd className="whitespace-pre-wrap break-words text-slate-900">{part.mine || "Nothing"}</dd>
                  </div>
                ))}
              </dl>
            ) : null}
          </li>
        ))}
      </ul>
    </Modal>
  );
}
