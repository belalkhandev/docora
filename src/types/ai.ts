import type { Doctor, DoctorSummary } from "./doctor";

export type BanglaProfileSource = Pick<
  Doctor,
  | "title"
  | "firstName"
  | "lastName"
  | "specialties"
  | "headline"
  | "bio"
  | "yearsOfExperience"
  | "services"
>;

export type Urgency = "routine" | "soon" | "emergency";

export interface SymptomSuggestion {
  specialty: string;
  summary: string;
  urgency: Urgency;
  advice: string[];
  doctors: DoctorSummary[];
}
