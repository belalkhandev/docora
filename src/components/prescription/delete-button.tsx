import { Trash2 } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import type { ActionResult } from "@/types/api";

interface DeleteButtonProps {
  label: string;
  title: string;
  description: string;
  remove: () => Promise<ActionResult>;
  onDeleted: () => void;
  iconOnly?: boolean;
  className?: string;
}

export function DeleteButton({ label, title, description, remove, onDeleted, iconOnly = false, className }: DeleteButtonProps) {
  const [asking, setAsking] = useState(false);
  const [pending, setPending] = useState(false);

  async function confirm() {
    setPending(true);
    const result = await remove();
    setPending(false);
    if (!result.ok) {
      toast.error(result.message);
      return;
    }
    setAsking(false);
    toast.success(result.message);
    onDeleted();
  }

  return (
    <>
      <Button
        variant="danger"
        size={iconOnly ? "icon" : "md"}
        aria-label={label}
        title={iconOnly ? "Delete" : undefined}
        onClick={() => setAsking(true)}
        className={className}
      >
        <Trash2 className="h-4 w-4" />
        {iconOnly ? null : "Delete"}
      </Button>
      {asking ? (
        <ConfirmDialog
          open
          destructive
          title={title}
          description={description}
          confirmLabel="Delete"
          pending={pending}
          onConfirm={() => void confirm()}
          onCancel={() => setAsking(false)}
        />
      ) : null}
    </>
  );
}

export const deletePatientText = (name: string) =>
  `${name}, with every prescription and vital sign you wrote for them, will no longer appear in any of your lists. This cannot be undone from here. Appointments stay as they are.`;
