"use client";

import { useState, useTransition } from "react";
import { LoaderCircle, Sparkles } from "lucide-react";
import { generateBanglaProfile } from "@/actions/ai";
import { RichTextEditor } from "@/components/forms/rich-text-editor";
import { TagInput } from "@/components/forms/tag-input";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";
import { FaqFields } from "./faq-fields";
import { toastAction } from "@/lib/toast";
import { cn, textLength } from "@/lib/utils";
import type { FieldErrors } from "@/types/api";
import type { DoctorLocalized, DoctorUpdateInput } from "@/types/doctor";

interface BanglaFieldsProps {
  source: DoctorUpdateInput;
  errors: FieldErrors;
  onChange: (value: DoctorLocalized) => void;
}

const emptyBangla: DoctorLocalized = { fullName: "", headline: "", bio: "", services: [], faqs: [] };

export function BanglaFields({ source, errors, onChange }: BanglaFieldsProps) {
  const value = source.bn ?? emptyBangla;
  const [status, setStatus] = useState<{ ok: boolean; message: string } | null>(null);
  const [isPending, startTransition] = useTransition();
  const set = <K extends keyof DoctorLocalized>(key: K, next: DoctorLocalized[K]) =>
    onChange({ ...value, [key]: next });

  function generate() {
    startTransition(async () => {
      const result = await toastAction(generateBanglaProfile({
        title: source.title,
        firstName: source.firstName,
        lastName: source.lastName,
        specialties: source.specialties,
        headline: source.headline,
        bio: source.bio,
        yearsOfExperience: source.yearsOfExperience,
        services: source.services,
      }), "Generating Bangla version…");
      if (result.ok && result.data) onChange({ ...result.data, faqs: value.faqs });
      setStatus({ ok: result.ok, message: result.message });
    });
  }

  return (
    <Card>
      <CardHeader
        title="Bangla version"
        description="Shown to patients who browse in Bangla. Write in English above, then let AI prepare this."
        action={
          <Button onClick={generate} disabled={isPending} className="shrink-0">
            {isPending ? (
              <LoaderCircle className="h-4 w-4 animate-spin" />
            ) : (
              <Sparkles className="h-4 w-4" />
            )}
            {isPending ? "Generating" : "Generate with AI"}
          </Button>
        }
      />
      <CardBody className="grid gap-4 sm:grid-cols-2">
        {status ? (
          <p
            role="status"
            className={cn(
              "rounded-md px-3 py-2.5 text-sm sm:col-span-2",
              status.ok ? "bg-emerald-50 text-emerald-700" : "bg-rose-50 text-rose-700",
            )}
          >
            {status.message}
          </p>
        ) : null}
        <Field label="Name in Bangla" htmlFor="bn-fullName" error={errors["bn.fullName"]}>
          <Input
            id="bn-fullName"
            lang="bn"
            value={value.fullName}
            onChange={(event) => set("fullName", event.target.value)}
          />
        </Field>
        <Field label="Headline in Bangla" htmlFor="bn-headline" error={errors["bn.headline"]}>
          <Input
            id="bn-headline"
            lang="bn"
            value={value.headline}
            onChange={(event) => set("headline", event.target.value)}
          />
        </Field>
        <Field
          label="Biography in Bangla"
          htmlFor="bn-bio"
          error={errors["bn.bio"]}
          hint={`${textLength(value.bio)}/3000 characters`}
          className="sm:col-span-2"
        >
          <RichTextEditor
            id="bn-bio"
            label="Biography in Bangla"
            lang="bn"
            compact
            value={value.bio}
            onChange={(bio) => set("bio", bio)}
            invalid={Boolean(errors["bn.bio"])}
          />
        </Field>
        <Field
          label="Services in Bangla"
          htmlFor="bn-services"
          error={errors["bn.services"]}
          className="sm:col-span-2"
        >
          <TagInput
            id="bn-services"
            value={value.services}
            onChange={(services) => set("services", services)}
            placeholder="যেমন: ইকোকার্ডিওগ্রাফি"
          />
        </Field>
        <div className="sm:col-span-2">
          <p className="mb-2 text-sm font-medium text-slate-700">Questions &amp; answers in Bangla</p>
          <FaqFields
            value={value.faqs}
            errors={errors}
            errorPrefix="bn.faqs"
            lang="bn"
            onChange={(faqs) => set("faqs", faqs)}
          />
        </div>
      </CardBody>
    </Card>
  );
}
