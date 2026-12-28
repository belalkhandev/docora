"use client";

import {
  useEffect,
  useState,
  useTransition,
  type FormEvent,
  type ReactNode,
} from "react";
import {
  Briefcase,
  CircleAlert,
  CircleCheck,
  CircleHelp,
  Eye,
  GraduationCap,
  Languages,
  LoaderCircle,
  Share2,
  Stethoscope,
  UserRound,
  type LucideIcon,
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select } from "@/components/ui/field";
import { toastAction } from "@/lib/toast";
import { capitalize, cn, textLength } from "@/lib/utils";
import type { ActionResult } from "@/types/api";
import {
  DOCTOR_STATUSES,
  DOCTOR_TYPES,
  MAX_SPECIALTIES,
  type DoctorStatus,
  type DoctorType,
  type DoctorUpdateInput,
} from "@/types/doctor";
import { BanglaFields } from "./bangla-fields";
import { EducationFields } from "./education-fields";
import { ExperienceFields } from "./experience-fields";
import { FaqFields } from "./faq-fields";
import { SpecialtyPicker } from "./specialty-picker";
import { RichTextEditor } from "@/components/forms/rich-text-editor";
import { TagInput } from "@/components/forms/tag-input";

interface ProfileFormProps {
  initialValues: DoctorUpdateInput;
  action: (values: DoctorUpdateInput) => Promise<ActionResult>;
  specialties: { name: string }[];
  canEditStatus?: boolean;
  /** More for the Visibility tab. It saves by itself. */
  visibility?: ReactNode;
  canEditType?: boolean;
}

type TabKey =
  | "visibility"
  | "basic"
  | "professional"
  | "degrees"
  | "experience"
  | "faq"
  | "social"
  | "bangla";

const TABS: { key: TabKey; label: string; icon: LucideIcon }[] = [
  { key: "visibility", label: "Visibility", icon: Eye },
  { key: "basic", label: "Basic information", icon: UserRound },
  { key: "professional", label: "Professional", icon: Stethoscope },
  { key: "degrees", label: "Degrees", icon: GraduationCap },
  { key: "experience", label: "Experience", icon: Briefcase },
  { key: "faq", label: "FAQ", icon: CircleHelp },
  { key: "social", label: "Social links", icon: Share2 },
  { key: "bangla", label: "Bangla", icon: Languages },
];

function tabOf(field: string): TabKey {
  if (field === "status") return "visibility";
  if (field.startsWith("education")) return "degrees";
  if (field.startsWith("experience")) return "experience";
  if (field.startsWith("faqs")) return "faq";
  if (field.startsWith("social")) return "social";
  if (field.startsWith("bn")) return "bangla";
  if (field.startsWith("specialties")) return "professional";
  if (
    [
      "type",
      "registrationNumber",
      "yearsOfExperience",
      "degrees",
      "services",
      "languages",
    ].includes(field)
  ) {
    return "professional";
  }
  return "basic";
}

function TabPanel({
  active,
  tab,
  children,
}: {
  active: TabKey;
  tab: TabKey;
  children: ReactNode;
}) {
  return (
    <div
      role="tabpanel"
      id={`profile-panel-${tab}`}
      aria-labelledby={`profile-tab-${tab}`}
      hidden={active !== tab}
      className="[&>*:first-child]:rounded-t-none [&>*:first-child]:border-t-0 [&>*:first-child]:pt-4"
    >
      {children}
    </div>
  );
}

export function ProfileForm({
  initialValues,
  action,
  specialties,
  canEditStatus = false,
  visibility,
  canEditType = false,
}: ProfileFormProps) {
  const [values, setValues] = useState(initialValues);
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};
  const specialtyError = Object.entries(errors).find(([field]) =>
    field.startsWith("specialties"),
  )?.[1];
  const tabs = TABS.filter(
    (item) => item.key !== "visibility" || canEditStatus,
  );
  const [tab, setTab] = useState<TabKey>(tabs[0].key);
  const errorCount = tabs.reduce<Record<string, number>>((counts, item) => {
    counts[item.key] = Object.keys(errors).filter(
      (field) => tabOf(field) === item.key,
    ).length;
    return counts;
  }, {});

  useEffect(() => {
    if (!result || result.ok) return;
    const first = Object.keys(result.fieldErrors)[0];
    // eslint-disable-next-line react-hooks/set-state-in-effect
    if (first) setTab(tabOf(first));
  }, [result]);

  function set<K extends keyof DoctorUpdateInput>(
    key: K,
    value: DoctorUpdateInput[K],
  ) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      setResult(await toastAction(action(values), "Saving profile…"));
    });
  }

  return (
    <form onSubmit={handleSubmit} noValidate className="pb-20">
      <div className="no-scrollbar overflow-x-auto overflow-y-hidden rounded-t-lg border border-b-0 border-slate-200 bg-white px-2">
        <div
          role="tablist"
          aria-label="Profile sections"
          className="flex w-max gap-2 border-b border-slate-200"
        >
          {tabs.map((item) => {
            const Icon = item.icon;
            const active = tab === item.key;

            return (
              <button
                key={item.key}
                type="button"
                role="tab"
                id={`profile-tab-${item.key}`}
                aria-selected={active}
                aria-controls={`profile-panel-${item.key}`}
                onClick={() => setTab(item.key)}
                className={cn(
                  "relative inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap px-3 py-3 text-sm font-medium transition-colors",
                  active
                    ? "text-brand-700"
                    : "text-slate-500 hover:text-slate-800",
                )}
              >
                <Icon className="h-[15px] w-[15px]" strokeWidth={2} />
                {item.label}
                {errorCount[item.key] > 0 ? (
                  <span className="flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[0.68rem] font-semibold text-white">
                    {errorCount[item.key]}
                  </span>
                ) : null}
                {active ? (
                  <span className="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-brand-600" />
                ) : null}
              </button>
            );
          })}
        </div>
      </div>

      {canEditStatus ? (
        <TabPanel active={tab} tab="visibility">
          <Card>
            <CardHeader
              title="Visibility"
              description="Control whether this profile is public."
            />
            <CardBody className="space-y-5">
              <Field
                label="Status"
                htmlFor="status"
                error={errors.status}
                hint="Only a published doctor can work in Docora and be shown to patients."
                className="max-w-xs"
              >
                <Select
                  id="status"
                  value={values.status}
                  onChange={(event) =>
                    set("status", event.target.value as DoctorStatus)
                  }
                >
                  {DOCTOR_STATUSES.map((status) => (
                    <option key={status} value={status}>
                      {capitalize(status)}
                    </option>
                  ))}
                </Select>
              </Field>
              {visibility}
            </CardBody>
          </Card>
        </TabPanel>
      ) : null}

      <TabPanel active={tab} tab="basic">
        <Card>
          <CardHeader
            title="Basic information"
            description="How patients will see you."
          />
          <CardBody className="grid gap-4 sm:grid-cols-6">
            <Field
              label="Title"
              htmlFor="title"
              error={errors.title}
              className="sm:col-span-1"
            >
              <Input
                id="title"
                value={values.title}
                onChange={(event) => set("title", event.target.value)}
              />
            </Field>
            <Field
              label="First name"
              htmlFor="firstName"
              error={errors.firstName}
              className="sm:col-span-2"
            >
              <Input
                id="firstName"
                value={values.firstName}
                onChange={(event) => set("firstName", event.target.value)}
                autoComplete="given-name"
              />
            </Field>
            <Field
              label="Last name"
              htmlFor="lastName"
              error={errors.lastName}
              className="sm:col-span-3"
            >
              <Input
                id="lastName"
                value={values.lastName}
                onChange={(event) => set("lastName", event.target.value)}
                autoComplete="family-name"
              />
            </Field>
            <Field
              label="Headline"
              htmlFor="headline"
              error={errors.headline}
              hint="A single sentence shown under your name."
              className="sm:col-span-6"
            >
              <Input
                id="headline"
                value={values.headline}
                onChange={(event) => set("headline", event.target.value)}
              />
            </Field>
            <Field
              label="Biography"
              htmlFor="bio"
              error={errors.bio}
              hint={`${textLength(values.bio)}/3000 characters`}
              className="sm:col-span-6"
            >
              <RichTextEditor
                id="bio"
                label="Biography"
                compact
                value={values.bio}
                onChange={(bio) => set("bio", bio)}
                invalid={Boolean(errors.bio)}
              />
            </Field>
            <Field
              label="Email"
              htmlFor="email"
              error={errors.email}
              className="sm:col-span-3"
            >
              <Input
                id="email"
                type="email"
                value={values.email}
                onChange={(event) => set("email", event.target.value)}
                autoComplete="email"
              />
            </Field>
            <Field
              label="Phone"
              htmlFor="phone"
              error={errors.phone}
              className="sm:col-span-3"
            >
              <Input
                id="phone"
                type="tel"
                value={values.phone}
                onChange={(event) => set("phone", event.target.value)}
                autoComplete="tel"
              />
            </Field>
          </CardBody>
        </Card>
      </TabPanel>

      <TabPanel active={tab} tab="professional">
        <Card>
          <CardHeader
            title="Professional details"
            description="Your credentials and expertise."
          />
          <CardBody className="grid gap-4 sm:grid-cols-2">
            <Field
              label="Specialties"
              htmlFor="specialties"
              error={specialtyError}
              hint={`Add every specialty you practise, up to ${MAX_SPECIALTIES}. Patients can find you under each one.`}
            >
              <SpecialtyPicker
                id="specialties"
                value={values.specialties}
                options={specialties.map((specialty) => specialty.name)}
                invalid={Boolean(specialtyError)}
                onChange={(next) => set("specialties", next)}
              />
            </Field>
            {canEditType ? (
              <Field label="Doctor type" htmlFor="type" error={errors.type}>
                <Select
                  id="type"
                  value={values.type}
                  onChange={(event) =>
                    set("type", event.target.value as DoctorType)
                  }
                >
                  {DOCTOR_TYPES.map((type) => (
                    <option key={type} value={type}>
                      {capitalize(type)}
                    </option>
                  ))}
                </Select>
              </Field>
            ) : null}
            <Field
              label="BMDC registration number"
              htmlFor="registrationNumber"
              error={errors.registrationNumber}
            >
              <Input
                id="registrationNumber"
                value={values.registrationNumber}
                onChange={(event) =>
                  set("registrationNumber", event.target.value)
                }
              />
            </Field>
            <Field
              label="Years of experience"
              htmlFor="yearsOfExperience"
              error={errors.yearsOfExperience}
            >
              <Input
                id="yearsOfExperience"
                type="number"
                min={0}
                value={values.yearsOfExperience}
                onChange={(event) =>
                  set("yearsOfExperience", event.target.valueAsNumber || 0)
                }
              />
            </Field>
            <Field
              label="Degrees"
              htmlFor="degrees"
              error={errors.degrees}
              hint="e.g. MBBS, FCPS (Medicine)"
            >
              <Input
                id="degrees"
                value={values.degrees}
                onChange={(event) => set("degrees", event.target.value)}
              />
            </Field>
            <Field
              label="Services"
              htmlFor="services"
              error={errors.services}
              hint="Press Enter to add each service."
              className="sm:col-span-2"
            >
              <TagInput
                id="services"
                value={values.services}
                onChange={(services) => set("services", services)}
                placeholder="e.g. Echocardiography"
              />
            </Field>
            <Field
              label="Languages"
              htmlFor="languages"
              error={errors.languages}
              className="sm:col-span-2"
            >
              <TagInput
                id="languages"
                value={values.languages}
                onChange={(languages) => set("languages", languages)}
                placeholder="e.g. English"
              />
            </Field>
          </CardBody>
        </Card>
      </TabPanel>

      <TabPanel active={tab} tab="faq">
        <Card>
          <CardHeader
            title="Frequently asked questions"
            description="Shown on your public profile. Answer what patients usually ask, such as your speciality, chamber, how to book and the conditions you treat."
          />
          <CardBody>
            <FaqFields
              value={values.faqs}
              errors={errors}
              errorPrefix="faqs"
              onChange={(faqs) => set("faqs", faqs)}
            />
          </CardBody>
        </Card>
      </TabPanel>

      <TabPanel active={tab} tab="social">
        <Card>
          <CardHeader
            title="Social links"
            description="Shown as icons on your doctor card. Without a website or LinkedIn link, your profile page is used."
          />
          <CardBody className="grid gap-4 sm:grid-cols-2">
            {(
              [
                ["facebook", "Facebook", "https://facebook.com/your.page"],
                ["youtube", "YouTube", "https://youtube.com/@yourchannel"],
                ["website", "Website", "https://your-website.com"],
                ["linkedin", "LinkedIn", "https://linkedin.com/in/yourname"],
              ] as const
            ).map(([key, label, placeholder]) => (
              <Field
                key={key}
                label={label}
                htmlFor={`social-${key}`}
                error={errors[`social.${key}`]}
              >
                <Input
                  id={`social-${key}`}
                  type="url"
                  inputMode="url"
                  placeholder={placeholder}
                  value={values.social[key]}
                  onChange={(event) =>
                    set("social", {
                      ...values.social,
                      [key]: event.target.value,
                    })
                  }
                />
              </Field>
            ))}
          </CardBody>
        </Card>
      </TabPanel>

      <TabPanel active={tab} tab="bangla">
        <BanglaFields
          source={values}
          errors={errors}
          onChange={(bn) => set("bn", bn)}
        />
      </TabPanel>

      <TabPanel active={tab} tab="degrees">
        <Card>
          <CardHeader
            title="Degrees"
            description="Each degree with its institute, country and passing year."
          />
          <CardBody>
            <EducationFields
              value={values.education}
              errors={errors}
              onChange={(education) => set("education", education)}
            />
          </CardBody>
        </Card>
      </TabPanel>

      <TabPanel active={tab} tab="experience">
        <Card>
          <CardHeader
            title="Experience"
            description="Leave the end year empty for current roles."
          />
          <CardBody>
            <ExperienceFields
              value={values.experience}
              errors={errors}
              onChange={(experience) => set("experience", experience)}
            />
          </CardBody>
        </Card>
      </TabPanel>

      <div className="panel-bottom-bar fixed bottom-0 right-0 z-30 border-t border-slate-200 bg-white transition-[left] duration-200 ease-in-out">
        <div className="flex items-center justify-between gap-4 px-4 py-3 sm:px-6">
          <p
            role="status"
            className={cn(
              "flex min-w-0 items-center gap-2 text-sm",
              result?.ok ? "text-emerald-700" : "text-rose-600",
            )}
          >
            {result ? (
              <>
                {result.ok ? (
                  <CircleCheck className="h-4 w-4 shrink-0" />
                ) : (
                  <CircleAlert className="h-4 w-4 shrink-0" />
                )}
                <span className="truncate">{result.message}</span>
              </>
            ) : null}
          </p>
          <div className="flex shrink-0 gap-2">
            <Button
              variant="secondary"
              disabled={isPending}
              onClick={() => {
                setValues(initialValues);
                setResult(null);
              }}
            >
              Discard
            </Button>
            <Button type="submit" disabled={isPending}>
              {isPending ? (
                <LoaderCircle className="h-4 w-4 animate-spin" />
              ) : null}
              {isPending ? "Saving" : "Save changes"}
            </Button>
          </div>
        </div>
      </div>
    </form>
  );
}
