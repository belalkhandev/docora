import { DateTimePicker } from "./date-time-picker";
import type { DateTimeMode } from "./date-time-picker";

export interface DatePickerProps {
  value?: string | null;
  onChange?: (iso: string | null) => void;
  placeholder?: string;
  invalid?: boolean;
  disabled?: boolean;
  fromYear?: number;
  toYear?: number;
  className?: string;
  id?: string;
  mode?: DateTimeMode;
  interval?: number;
  disablePast?: boolean;
  disableFuture?: boolean;
  minDate?: string;
  maxDate?: string;
}

export function DatePicker(props: DatePickerProps) {
  return <DateTimePicker {...props} />;
}
