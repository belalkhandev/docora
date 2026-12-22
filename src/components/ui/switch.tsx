import { cn } from "@/lib/utils";

interface SwitchProps {
  checked: boolean;
  onChange: (checked: boolean) => void;
  label: string;
  disabled?: boolean;
  id?: string;
  className?: string;
}

const track = (checked: boolean) =>
  cn("relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors", checked ? "bg-brand-600" : "bg-slate-300");

const knob = (checked: boolean) =>
  cn("inline-block h-5 w-5 rounded-full bg-white shadow transition-transform", checked ? "translate-x-[22px]" : "translate-x-0.5");

export function Switch({ checked, onChange, label, disabled = false, id, className }: SwitchProps) {
  return (
    <button
      type="button"
      id={id}
      role="switch"
      aria-checked={checked}
      aria-label={label}
      disabled={disabled}
      onClick={() => onChange(!checked)}
      className={cn(
        track(checked),
        "focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600",
        "disabled:cursor-not-allowed disabled:opacity-50",
        className,
      )}
    >
      <span aria-hidden="true" className={knob(checked)} />
    </button>
  );
}

/** Only the look of a switch, for a row that is the control itself, such as a menu item. */
export function SwitchLook({ checked }: { checked: boolean }) {
  return (
    <span aria-hidden="true" className={track(checked)}>
      <span className={knob(checked)} />
    </span>
  );
}
