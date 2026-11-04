import { GraduationCap } from "lucide-react";
import { Field, Input } from "@/components/ui/field";
import type { FieldErrors } from "@/types/api";
import type { Education } from "@/types/doctor";
import { Combobox } from "@/components/forms/combobox";
import { DEGREE_OPTIONS } from "@/lib/doctors/degrees";
import { RecordList } from "./record-list";

interface EducationFieldsProps {
  value: Education[];
  errors: FieldErrors;
  onChange: (value: Education[]) => void;
}

const keys = ["degree", "institution", "country", "year"] as const;

export function EducationFields({
  value,
  errors,
  onChange,
}: EducationFieldsProps) {
  const degreeOptions = [
    ...new Set([
      ...DEGREE_OPTIONS,
      ...value.map((item) => item.degree).filter(Boolean),
    ]),
  ];

  return (
    <RecordList
      items={value}
      onChange={onChange}
      blank={() => ({
        degree: "",
        institution: "",
        country: "Bangladesh",
        year: new Date().getFullYear(),
      })}
      icon={<GraduationCap className="h-5 w-5" />}
      addLabel="Add degree"
      emptyLabel="No degrees added yet."
      card={(item) => ({
        title: item.degree,
        details: [
          item.institution,
          item.country,
          item.year ? String(item.year) : "",
        ],
      })}
      errorFor={(index) =>
        keys.map((key) => errors[`education.${index}.${key}`]).find(Boolean)
      }
      isValid={(draft) =>
        draft.degree.trim() !== "" &&
        draft.institution.trim() !== "" &&
        draft.country.trim() !== "" &&
        draft.year >= 1950 &&
        draft.year <= new Date().getFullYear()
      }
      form={(draft, update) => (
        <div className="grid gap-4">
          <Field label="Degree" htmlFor="education-degree">
            <Combobox
              id="education-degree"
              autoFocus
              options={degreeOptions}
              placeholder="Search or type a degree"
              value={draft.degree}
              onChange={(degree) => update({ degree })}
            />
          </Field>
          <Field label="Institute" htmlFor="education-institution">
            <Input
              id="education-institution"
              value={draft.institution}
              onChange={(event) => update({ institution: event.target.value })}
            />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Country" htmlFor="education-country">
              <Input
                id="education-country"
                value={draft.country}
                onChange={(event) => update({ country: event.target.value })}
              />
            </Field>
            <Field label="Passing year" htmlFor="education-year">
              <Input
                id="education-year"
                type="number"
                value={draft.year || ""}
                onChange={(event) =>
                  update({ year: event.target.valueAsNumber || 0 })
                }
              />
            </Field>
          </div>
        </div>
      )}
    />
  );
}
