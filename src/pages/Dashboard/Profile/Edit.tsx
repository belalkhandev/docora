import { Head, Link } from "@inertiajs/react";
import { ExternalLink } from "lucide-react";
import { updateMyProfile } from "@/actions/doctors";
import { PageHeader } from "@/components/layout/page-header";
import { ProfileCard } from "@/components/profile-form/profile-card";
import { ProfileForm } from "@/components/profile-form/profile-form";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { getDoctorFullName, getProfileCompleteness, toDoctorFormValues } from "@/lib/doctors/helpers";
import { mapDoctor, type SpecialtyRef } from "@/lib/map";

interface Props {
  profile: Parameters<typeof mapDoctor>[0];
  chambers: Parameters<typeof mapDoctor>[2];
  specialties: SpecialtyRef[];
}

export default function ProfileEdit({ profile, chambers, specialties }: Props) {
  const doctor = mapDoctor(profile, specialties, chambers);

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
      <div className="grid gap-5 lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start">
        <ProfileCard
          firstName={doctor.firstName}
          lastName={doctor.lastName}
          name={getDoctorFullName(doctor)}
          specialty={doctor.specialty}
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
        <ProfileForm initialValues={toDoctorFormValues(doctor)} action={(values) => updateMyProfile(values, specialties)} />
      </div>
    </>
  );
}
