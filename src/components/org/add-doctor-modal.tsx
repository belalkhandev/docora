import { useState, useTransition } from "react";
import { addDoctor, type NewDoctorValues } from "@/actions/org";
import { SpecialtyPicker } from "@/components/profile-form/specialty-picker";
import { Field, Input, Select } from "@/components/ui/field";
import { FormModal } from "@/components/ui/form-modal";
import { toastAction } from "@/lib/toast";

interface AddDoctorModalProps {
  titles: string[];
  specialties: { slug: string; name: string }[];
  onClose: () => void;
  onInvite: () => void;
}

const empty: NewDoctorValues = { title: "Dr.", fullName: "", email: "", phone: "", gender: "male", doctorType: "medical", registrationNumber: "", specialties: [], degrees: "" };

export function AddDoctorModal({ titles, specialties, onClose, onInvite }: AddDoctorModalProps) {
  const [values, setValues] = useState(empty);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [isPending, startTransition] = useTransition();
  const specialtyError = Object.entries(errors).find(([field]) => field.startsWith("specialties"))?.[1];

  function set<K extends keyof NewDoctorValues>(key: K, value: NewDoctorValues[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function save() {
    startTransition(async () => {
      const slugs = values.specialties.flatMap((name) => specialties.find((item) => item.name === name)?.slug ?? []);
      const result = await toastAction(addDoctor({ ...values, specialties: slugs }), "Adding doctor…");
      if (result.ok) onClose();
      else setErrors(result.fieldErrors);
    });
  }

  return (
    <FormModal
      open
      onClose={onClose}
      title="Add a doctor"
      description="We create the doctor's Docora account and send the login to their phone. Docora checks the BMDC number before the profile goes live."
      submitLabel="Add doctor"
      pending={isPending}
      onSubmit={save}
      className="max-w-2xl"
      aside={
        <button type="button" onClick={onInvite} className="text-sm font-medium text-brand-700 hover:underline">
          Already on Docora? Invite instead
        </button>
      }
    >
      <div className="grid gap-5 sm:grid-cols-[11rem_minmax(0,1fr)]">
        <Field label="Title" htmlFor="d-title" error={errors.title}>
          <Select id="d-title" value={values.title} onChange={(event) => set("title", event.target.value)}>
            {titles.map((title) => (
              <option key={title} value={title}>
                {title}
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Full name" htmlFor="d-name" error={errors.fullName}>
          <Input id="d-name" value={values.fullName} onChange={(event) => set("fullName", event.target.value)} aria-invalid={Boolean(errors.fullName)} autoFocus />
        </Field>
      </div>
      <div className="grid gap-5 sm:grid-cols-2">
        <Field label="Mobile number" htmlFor="d-phone" error={errors.phone}>
          <Input id="d-phone" type="tel" value={values.phone} placeholder="01XXXXXXXXX" onChange={(event) => set("phone", event.target.value)} aria-invalid={Boolean(errors.phone)} />
        </Field>
        <Field label="Email" htmlFor="d-email" error={errors.email}>
          <Input id="d-email" type="email" value={values.email} onChange={(event) => set("email", event.target.value)} aria-invalid={Boolean(errors.email)} />
        </Field>
        <Field label="BMDC registration no." htmlFor="d-bmdc" error={errors.registrationNumber}>
          <Input id="d-bmdc" value={values.registrationNumber} placeholder="e.g. A-12345" onChange={(event) => set("registrationNumber", event.target.value)} aria-invalid={Boolean(errors.registrationNumber)} />
        </Field>
        <Field label="Type" htmlFor="d-type" error={errors.doctorType}>
          <Select id="d-type" value={values.doctorType} onChange={(event) => set("doctorType", event.target.value as NewDoctorValues["doctorType"])}>
            <option value="medical">Medical</option>
            <option value="dental">Dental</option>
          </Select>
        </Field>
        <Field label="Gender" htmlFor="d-gender" error={errors.gender}>
          <Select id="d-gender" value={values.gender} onChange={(event) => set("gender", event.target.value)}>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </Select>
        </Field>
        <Field label="Degrees (optional)" htmlFor="d-degrees" error={errors.degrees}>
          <Input id="d-degrees" value={values.degrees} placeholder="MBBS, FCPS (Medicine)" onChange={(event) => set("degrees", event.target.value)} aria-invalid={Boolean(errors.degrees)} />
        </Field>
      </div>
      <Field label="Specialties (optional)" htmlFor="d-specialties" error={specialtyError}>
        <SpecialtyPicker id="d-specialties" value={values.specialties} options={specialties.map((item) => item.name)} invalid={Boolean(specialtyError)} onChange={(next) => set("specialties", next)} />
      </Field>
    </FormModal>
  );
}
