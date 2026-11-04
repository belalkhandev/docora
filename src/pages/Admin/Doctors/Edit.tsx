import { Head, Link } from "@inertiajs/react";
import { ArrowLeft, ExternalLink } from "lucide-react";
import { updateDoctorAsAdmin } from "@/actions/doctors";
import { StatusBadge } from "@/components/doctors/status-badge";
import { PageHeader } from "@/components/layout/page-header";
import { ProfileForm } from "@/components/profile-form/profile-form";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { getDoctorFullName, toDoctorFormValues } from "@/lib/doctors/helpers";
import { mapDoctor, type SpecialtyRef } from "@/lib/map";

interface Props {
  doctorId: number;
  profile: Parameters<typeof mapDoctor>[0];
  chambers: Parameters<typeof mapDoctor>[2];
  specialties: SpecialtyRef[];
}

export default function AdminDoctorEdit({ doctorId, profile, chambers, specialties }: Props) {
  const doctor = mapDoctor(profile, specialties, chambers, { id: doctorId });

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
            <Link href={routes.doctorProfile(doctor.slug)} target="_blank" className={buttonStyles({ variant: "secondary" })}>
              <ExternalLink className="h-4 w-4" />
              View profile
            </Link>
          </>
        }
      />
      <ProfileForm initialValues={toDoctorFormValues(doctor)} action={(values) => updateDoctorAsAdmin(doctorId, values, specialties)} canEditStatus />
    </>
  );
}
