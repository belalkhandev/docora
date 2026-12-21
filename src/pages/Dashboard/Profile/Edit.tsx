import { Head, Link, usePage } from "@inertiajs/react";
import { ExternalLink } from "lucide-react";
import { updateMyProfile } from "@/actions/doctors";
import { PageHeader } from "@/components/layout/page-header";
import { ProfileCard } from "@/components/profile-form/profile-card";
import { ProfileForm } from "@/components/profile-form/profile-form";
import { SignatureCard } from "@/components/profile-form/signature-card";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { getDoctorFullName, getProfileCompleteness, toDoctorFormValues } from "@/lib/doctors/helpers";
import { mapDoctor, type SpecialtyRef } from "@/lib/map";
import type { BillingAccess } from "@/types/billing";

interface Props {
  profile: Parameters<typeof mapDoctor>[0];
  chambers: Parameters<typeof mapDoctor>[2];
  specialties: SpecialtyRef[];
  signature: string | null;
}

export default function ProfileEdit({ profile, chambers, specialties, signature }: Props) {
  const doctor = mapDoctor(profile, specialties, chambers);
  const access = usePage<{ panel: { doctor: { access?: BillingAccess } | null } | null }>().props.panel?.doctor?.access;

  return (
    <>
      <Head title="My profile · Dashboard" />
      <PageHeader
        title="My profile"
        actions={
          doctor.status === "published" ? (
            <Link href={routes.doctorProfile(doctor.slug)} target="_blank" className={buttonStyles({ variant: "secondary" })}>
              <ExternalLink className="h-4 w-4" />
              Preview
            </Link>
          ) : null
        }
      />
      {access && access.stage === "profile" ? (
        <div className="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
          <p className="font-semibold">Complete your profile to continue</p>
          <p className="mt-1">
            Add your specialties, degrees, BMDC number, phone, about text, photo and at least one chamber. Then {access.trial.eligible ? `start your free month (${access.trial.days} days, no payment) or pay the profile fee` : "pay the profile fee"} from{" "}
            <Link href={routes.dashboardBilling} className="font-semibold underline">
              Billing and plan
            </Link>
            . Appointments, prescriptions and the other tools open after our team approves your profile.
          </p>
        </div>
      ) : null}
      <div className="grid gap-5 lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start">
        <div className="space-y-4 lg:pb-20">
          <ProfileCard
            firstName={doctor.firstName}
            lastName={doctor.lastName}
            name={getDoctorFullName(doctor)}
            specialty={doctor.specialties.join(", ")}
            status={doctor.status}
            photoUrl={doctor.profilePhotoUrl}
            completeness={getProfileCompleteness(doctor)}
            rows={[
              { label: "BMDC reg.", value: doctor.registrationNumber },
              { label: "Experience", value: `${doctor.yearsOfExperience} years` },
              { label: "Email", value: doctor.email },
              { label: "Phone", value: doctor.phone },
            ]}
          />
          <SignatureCard signature={signature} />
        </div>
        <ProfileForm initialValues={toDoctorFormValues(doctor)} action={(values) => updateMyProfile(values, specialties)} specialties={specialties} />
      </div>
    </>
  );
}
