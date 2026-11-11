"use client";

import { useState, type FormEvent } from "react";
import { LoaderCircle } from "lucide-react";
import { cn } from "@/lib/utils";
import { RxDialog, dialogCancel, dialogConfirm, dialogInput } from "./dialog";

interface TemplateDialogProps {
  open: boolean;
  busy: boolean;
  groups: string[];
  error?: string;
  title?: string;
  description?: string;
  confirmLabel?: string;
  initialName?: string;
  initialGroup?: string;
  onClose: () => void;
  onSubmit: (name: string, group: string) => void;
}

type FormProps = Omit<TemplateDialogProps, "open" | "title" | "description">;

function TemplateForm({
  busy,
  groups,
  error,
  confirmLabel = "Save template",
  initialName = "",
  initialGroup = "",
  onClose,
  onSubmit,
}: FormProps) {
  const [name, setName] = useState(initialName);
  const [group, setGroup] = useState(initialGroup);

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (name.trim()) onSubmit(name.trim(), group.trim());
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div>
        <label htmlFor="template-name" className="mb-1.5 block text-sm font-medium text-gray-700">
          Template name
        </label>
        <input
          id="template-name"
          autoFocus
          maxLength={80}
          value={name}
          onChange={(event) => setName(event.target.value)}
          placeholder="e.g. Fever - adult"
          className={dialogInput}
        />
      </div>

      <div>
        <label htmlFor="template-group" className="mb-1.5 flex items-baseline justify-between text-sm font-medium text-gray-700">
          <span>Group</span>
          <span className="text-xs font-normal text-gray-500">Optional</span>
        </label>
        <input
          id="template-group"
          maxLength={60}
          value={group}
          onChange={(event) => setGroup(event.target.value)}
          placeholder="e.g. Medicine, Paediatrics"
          className={dialogInput}
        />
        {groups.length > 0 ? (
          <div className="mt-2 flex flex-wrap gap-1.5" role="group" aria-label="Existing groups">
            {groups.map((item) => {
              const picked = item.toLowerCase() === group.trim().toLowerCase();

              return (
                <button
                  key={item}
                  type="button"
                  aria-pressed={picked}
                  onClick={() => setGroup(picked ? "" : item)}
                  className={cn(
                    "rounded-full border px-2.5 py-1 text-xs font-medium transition-colors",
                    picked
                      ? "border-[#136AFB] bg-blue-50 text-[#136AFB]"
                      : "border-gray-200 text-gray-600 hover:bg-gray-50",
                  )}
                >
                  {item}
                </button>
              );
            })}
          </div>
        ) : null}
      </div>

      {error ? (
        <p role="alert" className="text-xs text-red-600">
          {error}
        </p>
      ) : null}

      <div className="flex justify-end gap-2 pt-2">
        <button type="button" onClick={onClose} disabled={busy} className={dialogCancel}>
          Cancel
        </button>
        <button type="submit" disabled={busy || !name.trim()} className={dialogConfirm}>
          {busy ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
          {confirmLabel}
        </button>
      </div>
    </form>
  );
}

export function TemplateDialog({
  open,
  onClose,
  title = "Save as template",
  description = "Saves this prescription as a reusable template. The patient and history are not included.",
  ...rest
}: TemplateDialogProps) {
  return (
    <RxDialog open={open} onClose={onClose} title={title} description={description}>
      <TemplateForm onClose={onClose} {...rest} />
    </RxDialog>
  );
}
