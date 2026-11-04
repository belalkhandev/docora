import type { DoctorSummary } from "./doctor";

export type HospitalOwnership = "Government" | "Private";

export interface Hospital {
  slug: string;
  name: string;
  nameBn: string;
  ownership: HospitalOwnership;
  featured: boolean;
  address: string;
  area: string;
  city: string;
  phone: string;
  emergencyPhone: string | null;
  website: string | null;
  established: number;
  beds: number;
  about: string;
  aboutBn: string;
  departments: string[];
}

export type HospitalSummary = Hospital & { doctorCount: number };

export type HospitalDetail = HospitalSummary & { doctors: DoctorSummary[] };

export type HospitalOption = Pick<
  Hospital,
  "slug" | "name" | "address" | "area" | "city" | "phone"
>;
