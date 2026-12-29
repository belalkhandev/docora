import { Head, Link } from "@inertiajs/react";
import { ArrowLeft, ExternalLink } from "lucide-react";
import { updateDoctorAsAdmin } from "@/actions/doctors";
import { ChambersManager } from "@/components/dashboard/chambers-manager";
import { ListedSwitch } from "@/components/doctors/listed-switch";
import { HiddenBadge, StatusBadge, UnclaimedBadge } from "@/components/doctors/status-badge";
import { PageHeader } from "@/components/layout/page-header";
import { ProfileCard } from "@/components/profile-form/profile-card";
import { ProfileForm } from "@/components/profile-form/profile-form";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { getDoctorFullName, getProfileCompleteness, toDoctorFormValues } from "@/lib/doctors/helpers";
import { mapDoctor, type SpecialtyRef } from "@/lib/map";
import type { HospitalOption } from "@/types/hospital";

interface Props {
  doctorId: number;
  profile: Parameters<typeof mapDoctor>[0];
  chambers: Parameters<typeof mapDoctor>[2];
  specialties: SpecialtyRef[];
  hospitals: HospitalOption[];
  is_listed: boolean;
  is_unclaimed: boolean;
  has_bmdc_certificate: boolean;
}

export default function AdminDoctorEdit({ doctorId, profile, chambers, specialties, hospitals, is_listed: isListed, is_unclaimed: isUnclaimed, has_bmdc_certificate: hasCertificate }: Props) {
  const doctor = mapDoctor(profile, specialties, chambers, { id: doctorId });
  const base = `${routes.adminDoctors}/${doctorId}`;

  return (
    <>
      <Head title="Edit doctor · Admin" />
      <Link href={routes.adminDoctors} className="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-900">
        <ArrowLeft className="h-4 w-4" />
        All doctors
      </Link>
      <PageHeader
        title={getDoctorFullName(doctor)}
        actions={
          <>
            <StatusBadge status={doctor.status} />
            {isUnclaimed ? <UnclaimedBadge /> : null}
            {isListed ? (
              <Link href={routes.doctorProfile(doctor.slug)} target="_blank" className={buttonStyles({ variant: "secondary" })}>
                <ExternalLink className="h-4 w-4" />
                View profile
              </Link>
            ) : (
              <HiddenBadge />
            )}
          </>
        }
      />
      <div className="grid gap-5 lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start">
        <ProfileCard
          firstName={doctor.firstName}
          lastName={doctor.lastName}
          name={getDoctorFullName(doctor)}
          specialty={doctor.specialties.join(", ")}
          status={doctor.status}
          photoUrl={doctor.profilePhotoUrl}
          photoEndpoint={`${base}/photo`}
          completeness={getProfileCompleteness(doctor)}
          rows={[
            { label: "BMDC reg.", value: doctor.registrationNumber },
            {
              label: "Certificate",
              value: hasCertificate ? (
                <a href={`${base}/bmdc-certificate`} target="_blank" rel="noreferrer" className="text-brand-700 hover:underline">
                  View BMDC certificate
                </a>
              ) : (
                "No certificate uploaded"
              ),
            },
            { label: "Experience", value: `${doctor.yearsOfExperience} years` },
            { label: "Email", value: doctor.email },
            { label: "Phone", value: doctor.phone },
          ]}
        />
        <div className="min-w-0 space-y-8">
          <ProfileForm initialValues={toDoctorFormValues(doctor)} action={(values) => updateDoctorAsAdmin(doctorId, values, specialties)} specialties={specialties} canEditStatus canEditType visibility={<ListedSwitch doctorId={doctorId} listed={isListed} />} />
          <section aria-labelledby="admin-chambers" className="-mt-12 space-y-4 pb-20">
            <h2 id="admin-chambers" className="font-display text-lg font-bold text-slate-900">
              Chambers
            </h2>
            <ChambersManager chambers={doctor.chambers} currency={doctor.currency} hospitals={hospitals} basePath={`${base}/chambers`} feeCanBeUnknown={isUnclaimed} />
          </section>
        </div>
      </div>
    </>
  );
}
