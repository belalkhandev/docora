import { CircleHelp } from "lucide-react";
import { Field, Input, Textarea } from "@/components/ui/field";
import type { FieldErrors } from "@/types/api";
import type { Faq } from "@/types/doctor";
import { RecordList } from "./record-list";

interface FaqFieldsProps {
  value: Faq[];
  errors: FieldErrors;
  /** Server error key prefix: "faqs" or "bn.faqs". */
  errorPrefix: string;
  lang?: string;
  onChange: (value: Faq[]) => void;
}

export function FaqFields({ value, errors, errorPrefix, lang, onChange }: FaqFieldsProps) {
  const id = lang ? `faq-${lang}` : "faq";

  return (
    <div className="space-y-3">
      <RecordList
        items={value}
        onChange={onChange}
        blank={() => ({ question: "", answer: "" })}
        icon={<CircleHelp className="h-5 w-5" />}
        addLabel="Add question"
        emptyLabel="No questions added yet."
        card={(item) => ({
          title: item.question,
          details: [item.answer.length > 140 ? `${item.answer.slice(0, 140)}…` : item.answer],
        })}
        errorFor={(index) =>
          (["question", "answer"] as const)
            .map((key) => errors[`${errorPrefix}.${index}.${key}`])
            .find(Boolean)
        }
        isValid={(draft) =>
          draft.question.trim() !== "" &&
          draft.question.length <= 200 &&
          draft.answer.trim() !== "" &&
          draft.answer.length <= 1500
        }
        form={(draft, update) => (
          <div className="grid gap-4">
            <Field label="Question" htmlFor={`${id}-question`}>
              <Input
                id={`${id}-question`}
                lang={lang}
                autoFocus
                maxLength={200}
                placeholder="e.g. Where does the doctor sit?"
                value={draft.question}
                onChange={(event) => update({ question: event.target.value })}
              />
            </Field>
            <Field label="Answer" htmlFor={`${id}-answer`} hint={`${draft.answer.length}/1500 characters`}>
              <Textarea
                id={`${id}-answer`}
                lang={lang}
                rows={5}
                maxLength={1500}
                value={draft.answer}
                onChange={(event) => update({ answer: event.target.value })}
              />
            </Field>
          </div>
        )}
      />
      {errors[errorPrefix] ? <p className="text-xs text-rose-600">{errors[errorPrefix]}</p> : null}
    </div>
  );
}
