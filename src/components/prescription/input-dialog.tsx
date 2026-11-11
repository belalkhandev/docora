"use client";

import { useState, type FormEvent } from "react";
import { LoaderCircle } from "lucide-react";
import { cn } from "@/lib/utils";
import { RxDialog, dialogCancel, dialogConfirm, dialogInput } from "./dialog";

interface InputDialogProps {
  open: boolean;
  busy: boolean;
  title: string;
  description?: string;
  label: string;
  placeholder?: string;
  confirmLabel: string;
  danger?: boolean;
  error?: string;
  multiline?: boolean;
  onClose: () => void;
  onSubmit: (value: string) => void;
}

function InputForm({
  busy,
  label,
  placeholder,
  confirmLabel,
  danger = false,
  error,
  multiline = false,
  onClose,
  onSubmit,
}: Omit<InputDialogProps, "open" | "title" | "description">) {
  const [value, setValue] = useState("");

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (value.trim()) onSubmit(value.trim());
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div>
        <label
          htmlFor="input-dialog-value"
          className="mb-1.5 block text-sm font-medium text-gray-700"
        >
          {label}
        </label>
        {multiline ? (
          <textarea
            id="input-dialog-value"
            rows={3}
            autoFocus
            value={value}
            onChange={(event) => setValue(event.target.value)}
            placeholder={placeholder}
            className={dialogInput}
          />
        ) : (
          <input
            id="input-dialog-value"
            autoFocus
            value={value}
            onChange={(event) => setValue(event.target.value)}
            placeholder={placeholder}
            className={dialogInput}
          />
        )}
        {error ? (
          <p role="alert" className="mt-1.5 text-xs text-red-600">
            {error}
          </p>
        ) : null}
      </div>
      <div className="flex justify-end gap-2 pt-2">
        <button
          type="button"
          onClick={onClose}
          disabled={busy}
          className={dialogCancel}
        >
          Cancel
        </button>
        <button
          type="submit"
          disabled={busy || !value.trim()}
          className={cn(dialogConfirm, danger && "bg-[#dc2626] hover:bg-[#b91c1c]")}
        >
          {busy ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
          {confirmLabel}
        </button>
      </div>
    </form>
  );
}

export function InputDialog({
  open,
  title,
  description,
  onClose,
  ...rest
}: InputDialogProps) {
  return (
    <RxDialog
      open={open}
      onClose={onClose}
      title={title}
      description={description}
    >
      <InputForm onClose={onClose} {...rest} />
    </RxDialog>
  );
}
