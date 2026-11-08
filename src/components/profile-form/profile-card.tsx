"use client";

import { useRef, useState, useTransition, type ReactNode } from "react";
import Image from "next/image";
import { useRouter } from "next/navigation";
import { Camera, LoaderCircle } from "lucide-react";
import { toast } from "sonner";
import { updateProfilePhoto } from "@/actions/doctors";
import { StatusBadge } from "@/components/doctors/status-badge";
import { cropToDataUrl } from "@/lib/image";
import { cn, getInitials } from "@/lib/utils";
import type { DoctorStatus } from "@/types/doctor";

interface ProfileCardProps {
  firstName: string;
  lastName: string;
  name: string;
  specialty: string;
  status: DoctorStatus;
  photoUrl: string | null;
  /** Upload endpoint; defaults to the signed-in doctor's own photo. */
  photoEndpoint?: string;
  rows: { label: string; value: ReactNode }[];
  completeness: { percent: number; missing: string[] };
}

const MAX_FILE_BYTES = 8 * 1024 * 1024;

export function ProfileCard({
  firstName,
  lastName,
  name,
  specialty,
  status,
  photoUrl,
  photoEndpoint,
  rows,
  completeness,
}: ProfileCardProps) {
  const router = useRouter();
  const input = useRef<HTMLInputElement>(null);
  const [isPending, startTransition] = useTransition();
  const [failed, setFailed] = useState("");

  function save(photo: string | null) {
    startTransition(async () => {
      const result = await updateProfilePhoto(photo, photoEndpoint);
      if (result.ok) {
        setFailed("");
        toast.success(result.message);
        router.refresh();
      } else {
        setFailed(result.message);
        toast.error(result.message);
      }
    });
  }

  async function choose(file: File | undefined) {
    if (input.current) input.current.value = "";
    if (!file) return;
    if (!file.type.startsWith("image/") || file.size > MAX_FILE_BYTES) {
      toast.error("Choose an image under 8 MB.");
      return;
    }

    try {
      save(await cropToDataUrl(file));
    } catch {
      toast.error("We could not read that image. Try a JPG or PNG.");
    }
  }

  return (
    <aside className="space-y-4">
      <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div className="relative h-72 w-full bg-white">
          {photoUrl ? (
            <Image
              src={photoUrl}
              alt={name}
              fill
              sizes="320px"
              unoptimized
              className="object-contain"
            />
          ) : (
            <span className="absolute inset-0 flex items-center justify-center font-display text-7xl font-bold text-brand-300">
              {getInitials(firstName, lastName)}
            </span>
          )}
          <button
            type="button"
            onClick={() => input.current?.click()}
            disabled={isPending}
            aria-label="Change profile photo"
            className="absolute bottom-3 right-3 flex h-10 w-10 items-center justify-center rounded-full bg-white text-brand-700 ring-1 ring-slate-200 transition-colors hover:bg-brand-50 disabled:opacity-70"
          >
            {isPending ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <Camera className="h-4 w-4" />}
          </button>
          <input
            ref={input}
            type="file"
            accept="image/jpeg,image/png,image/webp"
            className="hidden"
            onChange={(event) => void choose(event.target.files?.[0])}
          />
        </div>
        <div className="border-b border-slate-100 px-5 py-4 text-center">
          <h2 className="font-display text-xl font-bold text-slate-900">{name}</h2>
          <p className="text-sm text-slate-500">{specialty}</p>
          {failed ? <p className="mt-3 text-xs text-rose-600">{failed}</p> : null}
        </div>

        <dl className="divide-y divide-slate-100 px-5">
          {rows.map((row) => (
            <div key={row.label} className="flex items-start justify-between gap-4 py-2.5 text-sm">
              <dt className="shrink-0 text-slate-500">{row.label}</dt>
              <dd className="min-w-0 break-words text-right font-medium text-slate-800">{row.value || "-"}</dd>
            </div>
          ))}
          <div className="flex items-center justify-between gap-4 py-2.5 text-sm">
            <dt className="shrink-0 text-slate-500">Status</dt>
            <dd>
              <StatusBadge status={status} />
            </dd>
          </div>
        </dl>
      </div>

      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <div className="flex items-center justify-between">
          <p className="text-sm font-semibold text-slate-800">Profile completeness</p>
          <p className="text-sm font-semibold text-brand-700">{completeness.percent}%</p>
        </div>
        <div className="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
          <div
            className={cn("h-full rounded-full", completeness.percent === 100 ? "bg-emerald-500" : "bg-brand-600")}
            style={{ width: `${completeness.percent}%` }}
          />
        </div>
        {completeness.missing.length > 0 ? (
          <ul className="mt-3 space-y-1.5 text-xs text-slate-500">
            {completeness.missing.map((item) => (
              <li key={item} className="flex items-center gap-2">
                <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300" />
                {item}
              </li>
            ))}
          </ul>
        ) : (
          <p className="mt-3 text-xs text-emerald-700">Your profile is complete.</p>
        )}
      </div>
    </aside>
  );
}
