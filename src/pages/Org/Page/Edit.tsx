import { Head } from "@inertiajs/react";
import { ArrowDown, ArrowUp, ExternalLink, ImagePlus, Plus, Trash2 } from "lucide-react";
import { useState, useTransition, type ChangeEvent, type ReactNode } from "react";
import { publishPage, removeGalleryPhoto, savePage, uploadPageImage } from "@/actions/org";
import { RichTextEditor } from "@/components/forms/rich-text-editor";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Textarea } from "@/components/ui/field";
import { toastAction } from "@/lib/toast";
import { cn, textLength } from "@/lib/utils";

type Row = Record<string, string>;

interface PageValues {
  tagline: string | null;
  tagline_bn: string | null;
  about: string | null;
  about_bn: string | null;
  established: number | null;
  beds: number | null;
  accreditation: string | null;
  services: Row[];
  tests: Row[];
  locations: Row[];
  faqs: Row[];
  social: Record<string, string>;
  sections: string[];
  meta_title: string | null;
  meta_description: string | null;
}

interface Props {
  page: PageValues & { is_published: boolean; unpublished_reason: string | null; cover: string | null; logo: string | null; gallery: string[] };
  sections: { key: string }[];
  gaps: string[];
  previewUrl: string;
  publicUrl: string;
  isPharma: boolean;
  maxGallery: number;
}

const sectionLabel: Record<string, string> = {
  about: "About",
  services: "Services",
  tests: "Diagnostic tests",
  doctors: "Doctors",
  locations: "Locations",
  gallery: "Gallery",
  faqs: "FAQ",
  contact: "Contact",
};

const blank = {
  services: { name: "", name_bn: "", description: "", price: "" },
  tests: { name: "", sample: "", report_time: "", price: "" },
  locations: { name: "", address: "", area: "", phone: "", emergency_phone: "", hours: "", map_url: "" },
  faqs: { question: "", answer: "", question_bn: "", answer_bn: "" },
};

type ListKey = keyof typeof blank;

function Rows({ title, description, rows, onChange, add, children }: { title: string; description?: string; rows: Row[]; onChange: (rows: Row[]) => void; add: Row; children: (row: Row, set: (key: string, value: string) => void) => ReactNode }) {
  return (
    <Card>
      <CardHeader
        title={title}
        description={description}
        action={
          <Button size="sm" variant="ghost" onClick={() => onChange([...rows, { ...add }])}>
            <Plus className="h-4 w-4" />
            Add
          </Button>
        }
      />
      <CardBody className="space-y-4">
        {rows.length === 0 ? <p className="text-sm text-slate-500">Nothing yet.</p> : null}
        {rows.map((row, index) => (
          <div key={index} className="relative rounded-lg border border-slate-200 p-4 pr-12">
            <Button size="icon" variant="ghost" aria-label="Remove" className="absolute right-2 top-2" onClick={() => onChange(rows.filter((_, position) => position !== index))}>
              <Trash2 className="h-4 w-4" />
            </Button>
            {children(row, (key, value) => onChange(rows.map((item, position) => (position === index ? { ...item, [key]: value } : item))))}
          </div>
        ))}
      </CardBody>
    </Card>
  );
}

export default function OrgPageEdit(props: Props) {
  const { page, gaps, previewUrl, publicUrl, isPharma, maxGallery } = props;
  const allowed = props.sections.map((section) => section.key);
  const [values, setValues] = useState<PageValues>({
    tagline: page.tagline,
    tagline_bn: page.tagline_bn,
    about: page.about,
    about_bn: page.about_bn,
    established: page.established,
    beds: page.beds,
    accreditation: page.accreditation,
    services: page.services,
    tests: page.tests,
    locations: page.locations,
    faqs: page.faqs,
    social: { ...page.social },
    sections: page.sections,
    meta_title: page.meta_title,
    meta_description: page.meta_description,
  });
  const [lang, setLang] = useState<"en" | "bn">("en");
  const [isPending, startTransition] = useTransition();
  const bn = lang === "bn";

  function set<K extends keyof PageValues>(key: K, value: PageValues[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  const setList = (key: ListKey) => (rows: Row[]) => set(key, rows);

  function move(key: string, by: -1 | 1) {
    const order = [...values.sections];
    const index = order.indexOf(key);
    const target = index + by;
    if (index < 0 || target < 0 || target >= order.length) return;
    [order[index], order[target]] = [order[target], order[index]];
    set("sections", order);
  }

  function toggle(key: string, on: boolean) {
    set("sections", on ? [...values.sections, key] : values.sections.filter((item) => item !== key));
  }

  function save() {
    startTransition(async () => {
      await toastAction(savePage({ ...values }), "Saving…");
    });
  }

  function setPublished(publish: boolean) {
    startTransition(async () => {
      await toastAction(publishPage(publish), publish ? "Publishing…" : "Unpublishing…");
    });
  }

  function upload(kind: "cover" | "logo" | "gallery") {
    return (event: ChangeEvent<HTMLInputElement>) => {
      const file = event.target.files?.[0];
      event.target.value = "";
      if (!file) return;
      startTransition(async () => {
        await toastAction(uploadPageImage(kind, file), "Uploading…");
      });
    };
  }

  const ordered = [...values.sections.filter((key) => allowed.includes(key)), ...allowed.filter((key) => !values.sections.includes(key))];
  const uploadButton = (kind: "cover" | "logo" | "gallery", label: string) => (
    <label className={cn(buttonStyles({ size: "sm", variant: "secondary" }), "cursor-pointer")}>
      <ImagePlus className="h-4 w-4" />
      {label}
      <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={upload(kind)} disabled={isPending} />
    </label>
  );

  return (
    <>
      <Head title="Public page · Docora" />
      <PageHeader
        title="Public page"
        lead="What patients see about you on Docora. Changes on a live page show at once."
        actions={
          <div className="flex flex-wrap gap-2">
            <a href={previewUrl} target="_blank" rel="noreferrer" className={buttonStyles({ size: "sm", variant: "secondary" })}>
              <ExternalLink className="h-4 w-4" />
              Preview
            </a>
            {page.is_published ? (
              <Button size="sm" variant="secondary" disabled={isPending} onClick={() => setPublished(false)}>
                Unpublish
              </Button>
            ) : (
              <Button size="sm" variant="secondary" disabled={isPending || gaps.length > 0} onClick={() => setPublished(true)}>
                Publish
              </Button>
            )}
            <Button size="sm" disabled={isPending} onClick={save}>
              Save
            </Button>
          </div>
        }
      />

      <div className="max-w-4xl space-y-4">
        <div className="flex flex-wrap items-center gap-3 text-sm">
          {page.is_published ? (
            <>
              <Badge tone="success">Live</Badge>
              <a href={publicUrl} target="_blank" rel="noreferrer" className="font-medium text-brand-700 hover:underline">
                {publicUrl}
              </a>
            </>
          ) : (
            <Badge tone="neutral">Draft</Badge>
          )}
          <div className="ml-auto inline-flex rounded-md border border-slate-200 p-0.5" role="tablist" aria-label="Language">
            {(["en", "bn"] as const).map((option) => (
              <button
                key={option}
                type="button"
                role="tab"
                aria-selected={lang === option}
                onClick={() => setLang(option)}
                className={cn("rounded px-3 py-1 text-sm font-medium", lang === option ? "bg-brand-600 text-white" : "text-slate-600 hover:text-slate-900")}
              >
                {option === "en" ? "English" : "বাংলা"}
              </button>
            ))}
          </div>
        </div>

        {page.unpublished_reason && !page.is_published ? (
          <div className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">Docora took this page down: {page.unpublished_reason}</div>
        ) : null}
        {!page.is_published && gaps.length > 0 ? (
          <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <p className="font-medium">Before you can publish:</p>
            <ul className="mt-1 list-disc pl-5">
              {gaps.map((gap) => (
                <li key={gap}>{gap}</li>
              ))}
            </ul>
            <p className="mt-1 text-amber-700">Save your changes first; this list updates after saving.</p>
          </div>
        ) : null}
        {isPharma ? (
          <p className="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
            A pharmaceutical company page is a company profile: about, locations, doctors, gallery and contact. It never shows brand medicines, prices or claims.
          </p>
        ) : null}

        <Card>
          <CardHeader title="Top of the page" />
          <CardBody className="space-y-4">
            <div className="flex flex-wrap items-center gap-4">
              <div className="h-24 w-48 overflow-hidden rounded-lg bg-slate-100">{page.cover ? <img src={page.cover} alt="Cover" className="h-full w-full object-cover" /> : null}</div>
              {uploadButton("cover", page.cover ? "Change cover" : "Add cover")}
              <div className="h-16 w-16 overflow-hidden rounded-lg border border-slate-200 bg-white">{page.logo ? <img src={page.logo} alt="Logo" className="h-full w-full object-contain p-1" /> : null}</div>
              {uploadButton("logo", page.logo ? "Change logo" : "Add logo")}
            </div>
            <Field label={bn ? "Tagline (বাংলা)" : "Tagline"} htmlFor="p-tagline" hint="One line under your name.">
              <Input id="p-tagline" maxLength={160} value={(bn ? values.tagline_bn : values.tagline) ?? ""} onChange={(event) => set(bn ? "tagline_bn" : "tagline", event.target.value)} />
            </Field>
          </CardBody>
        </Card>

        <Card>
          <CardHeader title="About" />
          <CardBody className="space-y-4">
            <Field label={bn ? "About (বাংলা)" : "About"} htmlFor="p-about" hint={`${textLength((bn ? values.about_bn : values.about) ?? "")}/5000 characters`}>
              <RichTextEditor key={lang} id="p-about" label={bn ? "About in Bangla" : "About"} lang={lang} compact value={(bn ? values.about_bn : values.about) ?? ""} onChange={(about) => set(bn ? "about_bn" : "about", about)} />
            </Field>
            <div className="grid gap-4 sm:grid-cols-3">
              <Field label="Established (year)" htmlFor="p-est">
                <Input id="p-est" type="number" value={values.established ?? ""} onChange={(event) => set("established", event.target.value ? Number(event.target.value) : null)} />
              </Field>
              <Field label="Beds" htmlFor="p-beds">
                <Input id="p-beds" type="number" value={values.beds ?? ""} onChange={(event) => set("beds", event.target.value ? Number(event.target.value) : null)} />
              </Field>
              <Field label="Accreditation" htmlFor="p-acc">
                <Input id="p-acc" value={values.accreditation ?? ""} onChange={(event) => set("accreditation", event.target.value)} />
              </Field>
            </div>
          </CardBody>
        </Card>

        <Card>
          <CardHeader title="Sections" description="Turn sections on or off and set their order. Empty sections are skipped on the page." />
          <CardBody>
            <ul className="divide-y divide-slate-100">
              {ordered.map((key) => {
                const on = values.sections.includes(key);
                const position = values.sections.indexOf(key);
                return (
                  <li key={key} className="flex items-center gap-3 py-2">
                    <input id={`s-${key}`} type="checkbox" checked={on} onChange={(event) => toggle(key, event.target.checked)} className="h-4 w-4 rounded border-slate-300 text-brand-600" />
                    <label htmlFor={`s-${key}`} className={cn("flex-1 text-sm", on ? "text-slate-900" : "text-slate-400")}>
                      {sectionLabel[key] ?? key}
                    </label>
                    <Button size="icon" variant="ghost" aria-label={`Move ${sectionLabel[key]} up`} disabled={!on || position === 0} onClick={() => move(key, -1)}>
                      <ArrowUp className="h-4 w-4" />
                    </Button>
                    <Button size="icon" variant="ghost" aria-label={`Move ${sectionLabel[key]} down`} disabled={!on || position === values.sections.length - 1} onClick={() => move(key, 1)}>
                      <ArrowDown className="h-4 w-4" />
                    </Button>
                  </li>
                );
              })}
            </ul>
          </CardBody>
        </Card>

        {allowed.includes("services") ? (
          <Rows title="Services" description="Departments or services, with an optional starting price." rows={values.services} onChange={setList("services")} add={blank.services}>
            {(row, setField) => (
              <div className="grid gap-3 sm:grid-cols-2">
                <Field label={bn ? "Name (বাংলা)" : "Name"} htmlFor="">
                  <Input value={(bn ? row.name_bn : row.name) ?? ""} onChange={(event) => setField(bn ? "name_bn" : "name", event.target.value)} />
                </Field>
                <Field label="Starting price (৳)" htmlFor="">
                  <Input value={row.price ?? ""} onChange={(event) => setField("price", event.target.value)} />
                </Field>
                <Field label="Short description" htmlFor="" className="sm:col-span-2">
                  <Input value={row.description ?? ""} onChange={(event) => setField("description", event.target.value)} />
                </Field>
              </div>
            )}
          </Rows>
        ) : null}

        {allowed.includes("tests") ? (
          <Rows title="Diagnostic tests" rows={values.tests} onChange={setList("tests")} add={blank.tests}>
            {(row, setField) => (
              <div className="grid gap-3 sm:grid-cols-4">
                <Field label="Test" htmlFor="" className="sm:col-span-2">
                  <Input value={row.name ?? ""} onChange={(event) => setField("name", event.target.value)} />
                </Field>
                <Field label="Sample" htmlFor="">
                  <Input value={row.sample ?? ""} onChange={(event) => setField("sample", event.target.value)} />
                </Field>
                <Field label="Report time" htmlFor="">
                  <Input value={row.report_time ?? ""} onChange={(event) => setField("report_time", event.target.value)} />
                </Field>
                <Field label="Price (৳)" htmlFor="">
                  <Input value={row.price ?? ""} onChange={(event) => setField("price", event.target.value)} />
                </Field>
              </div>
            )}
          </Rows>
        ) : null}

        <Rows title="Locations" description="At least one location with an address is needed to publish." rows={values.locations} onChange={setList("locations")} add={blank.locations}>
          {(row, setField) => (
            <div className="grid gap-3 sm:grid-cols-2">
              <Field label="Branch name" htmlFor="">
                <Input value={row.name ?? ""} onChange={(event) => setField("name", event.target.value)} placeholder="e.g. Main campus" />
              </Field>
              <Field label="Area" htmlFor="">
                <Input value={row.area ?? ""} onChange={(event) => setField("area", event.target.value)} placeholder="e.g. Dhanmondi" />
              </Field>
              <Field label="Address" htmlFor="" className="sm:col-span-2">
                <Input value={row.address ?? ""} onChange={(event) => setField("address", event.target.value)} />
              </Field>
              <Field label="Phone" htmlFor="">
                <Input value={row.phone ?? ""} onChange={(event) => setField("phone", event.target.value)} />
              </Field>
              <Field label="Emergency phone" htmlFor="">
                <Input value={row.emergency_phone ?? ""} onChange={(event) => setField("emergency_phone", event.target.value)} />
              </Field>
              <Field label="Opening hours" htmlFor="">
                <Input value={row.hours ?? ""} onChange={(event) => setField("hours", event.target.value)} placeholder="e.g. Open 24 hours" />
              </Field>
              <Field label="Map link (https)" htmlFor="">
                <Input value={row.map_url ?? ""} onChange={(event) => setField("map_url", event.target.value)} />
              </Field>
            </div>
          )}
        </Rows>

        <Card>
          <CardHeader title="Gallery" description={`Up to ${maxGallery} photos. They are resized and saved as WebP.`} action={page.gallery.length < maxGallery ? uploadButton("gallery", "Add photo") : null} />
          <CardBody>
            {page.gallery.length === 0 ? (
              <p className="text-sm text-slate-500">No photos yet.</p>
            ) : (
              <ul className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                {page.gallery.map((photo, index) => (
                  <li key={photo} className="relative overflow-hidden rounded-lg bg-slate-100">
                    <img src={photo} alt="" className="aspect-[4/3] w-full object-cover" />
                    <Button
                      size="icon"
                      variant="secondary"
                      aria-label="Remove photo"
                      className="absolute right-1.5 top-1.5"
                      disabled={isPending}
                      onClick={() =>
                        startTransition(async () => {
                          await toastAction(removeGalleryPhoto(index), "Removing…");
                        })
                      }
                    >
                      <Trash2 className="h-4 w-4" />
                    </Button>
                  </li>
                ))}
              </ul>
            )}
          </CardBody>
        </Card>

        <Rows title="FAQ" description="Also shown to search engines as questions and answers." rows={values.faqs} onChange={setList("faqs")} add={blank.faqs}>
          {(row, setField) => (
            <div className="space-y-3">
              <Field label={bn ? "Question (বাংলা)" : "Question"} htmlFor="">
                <Input value={(bn ? row.question_bn : row.question) ?? ""} onChange={(event) => setField(bn ? "question_bn" : "question", event.target.value)} />
              </Field>
              <Field label={bn ? "Answer (বাংলা)" : "Answer"} htmlFor="">
                <Textarea rows={3} value={(bn ? row.answer_bn : row.answer) ?? ""} onChange={(event) => setField(bn ? "answer_bn" : "answer", event.target.value)} />
              </Field>
            </div>
          )}
        </Rows>

        <Card>
          <CardHeader title="Contact and search" description="Phone and email come from Settings." />
          <CardBody className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              {(["website", "facebook", "youtube", "linkedin"] as const).map((network) => (
                <Field key={network} label={network === "website" ? "Website" : network[0].toUpperCase() + network.slice(1)} htmlFor={`p-${network}`}>
                  <Input id={`p-${network}`} type="url" placeholder="https://" value={values.social[network] ?? ""} onChange={(event) => set("social", { ...values.social, [network]: event.target.value })} />
                </Field>
              ))}
            </div>
            <Field label="Search title" htmlFor="p-meta-title" hint="Up to 70 characters. Your name is used if empty.">
              <Input id="p-meta-title" maxLength={70} value={values.meta_title ?? ""} onChange={(event) => set("meta_title", event.target.value)} />
            </Field>
            <Field label="Search description" htmlFor="p-meta-desc" hint="Up to 170 characters.">
              <Textarea id="p-meta-desc" rows={2} maxLength={170} value={values.meta_description ?? ""} onChange={(event) => set("meta_description", event.target.value)} />
            </Field>
          </CardBody>
        </Card>

        <div className="flex justify-end">
          <Button disabled={isPending} onClick={save}>
            Save
          </Button>
        </div>
      </div>
    </>
  );
}
