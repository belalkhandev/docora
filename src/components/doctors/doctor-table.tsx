import Link from "next/link";
import { ExternalLink, Pencil, SearchX, Star } from "lucide-react";
import { Avatar } from "@/components/ui/avatar";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { getDoctorFullName } from "@/lib/doctors/helpers";
import { formatDate } from "@/lib/utils";
import type { DoctorSummary } from "@/types/doctor";
import { HiddenBadge, StatusBadge, UnclaimedBadge } from "./status-badge";
import { TypeBadge } from "./type-badge";

const headCell = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500";
const cell = "px-5 py-3.5 text-sm text-slate-600";

export function DoctorTable({ doctors }: { doctors: DoctorSummary[] }) {
  if (doctors.length === 0) {
    return (
      <div className="flex flex-col items-center px-6 py-16 text-center">
        <span className="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
          <SearchX className="h-6 w-6" />
        </span>
        <p className="mt-4 text-sm font-medium text-slate-900">No doctors found</p>
        <p className="mt-1 text-sm text-slate-500">Try a different search term or clear the filters.</p>
      </div>
    );
  }

  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-[720px] border-collapse">
        <thead className="border-b border-slate-100 bg-slate-50/60">
          <tr>
            <th className={headCell}>Doctor</th>
            <th className={headCell}>Specialty</th>
            <th className={headCell}>Location</th>
            <th className={headCell}>Rating</th>
            <th className={headCell}>Status</th>
            <th className={headCell}>Joined</th>
            <th className={`${headCell} text-right`}>Actions</th>
          </tr>
        </thead>
        <tbody className="divide-y divide-slate-100">
          {doctors.map((doctor) => (
            <tr key={doctor.id} className="transition-colors hover:bg-slate-50/70">
              <td className={cell}>
                <div className="flex items-center gap-3">
                  <Avatar
                    id={doctor.id}
                    firstName={doctor.firstName}
                    lastName={doctor.lastName}
                    src={doctor.profilePhotoUrl}
                  />
                  <div className="min-w-0">
                    <div className="flex items-center gap-2">
                      <Link
                        href={routes.adminDoctorEdit(doctor.id)}
                        className="block truncate font-medium text-slate-900 hover:text-brand-700"
                      >
                        {getDoctorFullName(doctor)}
                      </Link>
                      <TypeBadge type={doctor.type} />
                    </div>
                    <p className="truncate text-xs text-slate-500">{doctor.email}</p>
                  </div>
                </div>
              </td>
              <td className={cell}>{doctor.specialty}</td>
              <td className={cell}>
                {doctor.areas.length > 0 ? `${doctor.areas.join(", ")} · ${doctor.city}` : "—"}
              </td>
              <td className={cell}>
                <span className="inline-flex items-center gap-1">
                  <Star className="h-3.5 w-3.5 fill-amber-400 text-amber-400" />
                  <span className="font-medium text-slate-900">{doctor.rating.toFixed(1)}</span>
                  <span className="text-xs text-slate-400">({doctor.reviewCount})</span>
                </span>
              </td>
              <td className={cell}>
                <span className="inline-flex flex-col items-start gap-1">
                  <StatusBadge status={doctor.status} />
                  {doctor.isUnclaimed ? <UnclaimedBadge /> : null}
                  {doctor.isListed === false ? <HiddenBadge /> : null}
                </span>
              </td>
              <td className={`${cell} whitespace-nowrap`}>{formatDate(doctor.createdAt)}</td>
              <td className={cell}>
                <div className="flex justify-end gap-1">
                  {doctor.isListed === false ? null : (
                    <Link
                      href={routes.doctorProfile(doctor.slug)}
                      target="_blank"
                      aria-label={`View ${getDoctorFullName(doctor)} public profile`}
                      className={buttonStyles({ variant: "ghost", size: "icon" })}
                    >
                      <ExternalLink className="h-4 w-4" />
                    </Link>
                  )}
                  <Link
                    href={routes.adminDoctorEdit(doctor.id)}
                    aria-label={`Edit ${getDoctorFullName(doctor)}`}
                    className={buttonStyles({ variant: "ghost", size: "icon" })}
                  >
                    <Pencil className="h-4 w-4" />
                  </Link>
                </div>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
