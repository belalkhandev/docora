import { LoaderCircle } from "lucide-react";
import { useId, type FormEvent, type ReactNode } from "react";
import { Button } from "@/components/ui/button";
import { Modal } from "@/components/ui/modal";

interface FormModalProps {
  open: boolean;
  onClose: () => void;
  title: string;
  description?: string;
  submitLabel: string;
  cancelLabel?: string;
  pending?: boolean;
  disabled?: boolean;
  onSubmit: () => void;
  aside?: ReactNode;
  className?: string;
  children: ReactNode;
}

export function FormModal({ open, onClose, title, description, submitLabel, cancelLabel = "Cancel", pending = false, disabled = false, onSubmit, aside, className = "max-w-xl", children }: FormModalProps) {
  const formId = useId();

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!pending && !disabled) onSubmit();
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={title}
      description={description}
      className={className}
      footer={
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>{aside}</div>
          <div className="flex gap-2">
            <Button variant="secondary" disabled={pending} onClick={onClose}>
              {cancelLabel}
            </Button>
            <Button type="submit" form={formId} disabled={pending || disabled}>
              {pending ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
              {submitLabel}
            </Button>
          </div>
        </div>
      }
    >
      <form id={formId} onSubmit={submit} noValidate className="space-y-5 px-6 py-6 sm:px-8">
        {children}
      </form>
    </Modal>
  );
}
