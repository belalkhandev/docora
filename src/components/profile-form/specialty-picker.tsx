import { X } from "lucide-react";
import { Select } from "@/components/ui/select";
import { MAX_SPECIALTIES } from "@/types/doctor";

interface SpecialtyPickerProps {
  id: string;
  value: string[];
  options: string[];
  invalid: boolean;
  onChange: (value: string[]) => void;
}

export function SpecialtyPicker({ id, value, options, invalid, onChange }: SpecialtyPickerProps) {
  const full = value.length >= MAX_SPECIALTIES;

  return (
    <div className="space-y-2.5">
      <Select
        id={id}
        value=""
        onChange={(event) => {
          if (event.target.value) onChange([...value, event.target.value]);
        }}
        searchPlaceholder="Search specialty…"
        disabled={full}
        aria-invalid={invalid}
      >
        <option value="">{full ? `${MAX_SPECIALTIES} specialties added` : "Add a specialty"}</option>
        {options
          .filter((name) => !value.includes(name))
          .map((name) => (
            <option key={name} value={name}>
              {name}
            </option>
          ))}
      </Select>
      {value.length > 0 ? (
        <ul className="flex flex-wrap gap-2">
          {value.map((name) => (
            <li
              key={name}
              className="inline-flex items-center gap-1 rounded-full bg-brand-50 py-1 pl-3 pr-1.5 text-sm text-brand-800"
            >
              {name}
              <button
                type="button"
                onClick={() => onChange(value.filter((item) => item !== name))}
                aria-label={`Remove ${name}`}
                className="rounded-full p-0.5 text-brand-600 hover:bg-brand-100"
              >
                <X className="h-3.5 w-3.5" />
              </button>
            </li>
          ))}
        </ul>
      ) : null}
    </div>
  );
}
