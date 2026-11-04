import { Briefcase } from "lucide-react";
import { Field, Input } from "@/components/ui/field";
import type { FieldErrors } from "@/types/api";
import type { Experience } from "@/types/doctor";
import { RecordList } from "./record-list";

interface ExperienceFieldsProps {
  value: Experience[];
  errors: FieldErrors;
  onChange: (value: Experience[]) => void;
}

const keys = ["role", "organization", "startYear", "endYear"] as const;

export function ExperienceFields({
  value,
  errors,
  onChange,
}: ExperienceFieldsProps) {
  return (
    <RecordList
      items={value}
      onChange={onChange}
      blank={() => ({
        role: "",
        organization: "",
        startYear: new Date().getFullYear(),
        endYear: null,
      })}
      icon={<Briefcase className="h-5 w-5" />}
      addLabel="Add experience"
      emptyLabel="No experience added yet."
      card={(item) => ({
        title: item.role,
        details: [
          item.organization,
          `${item.startYear || "?"} – ${item.endYear ?? "Present"}`,
        ],
      })}
      errorFor={(index) =>
        keys.map((key) => errors[`experience.${index}.${key}`]).find(Boolean)
      }
      isValid={(draft) =>
        draft.role.trim() !== "" &&
        draft.organization.trim() !== "" &&
        draft.startYear >= 1950 &&
        draft.startYear <= new Date().getFullYear() &&
        (draft.endYear === null ||
          (draft.endYear >= draft.startYear &&
            draft.endYear <= new Date().getFullYear()))
      }
      form={(draft, update) => (
        <div className="grid gap-4">
          <Field label="Designation" htmlFor="experience-role">
            <Input
              id="experience-role"
              autoFocus
              value={draft.role}
              onChange={(event) => update({ role: event.target.value })}
            />
          </Field>
          <Field label="Organization" htmlFor="experience-organization">
            <Input
              id="experience-organization"
              value={draft.organization}
              onChange={(event) => update({ organization: event.target.value })}
            />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="From" htmlFor="experience-start">
              <Input
                id="experience-start"
                type="number"
                value={draft.startYear || ""}
                onChange={(event) =>
                  update({ startYear: event.target.valueAsNumber || 0 })
                }
              />
            </Field>
            <Field
              label="To"
              htmlFor="experience-end"
              hint="Leave empty for a current role."
            >
              <Input
                id="experience-end"
                type="number"
                placeholder="Present"
                value={draft.endYear ?? ""}
                onChange={(event) =>
                  update({ endYear: event.target.valueAsNumber || null })
                }
              />
            </Field>
          </div>
        </div>
      )}
    />
  );
}
