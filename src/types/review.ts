export const RATINGS = [5, 4, 3, 2, 1] as const;

export type Rating = (typeof RATINGS)[number];

export interface Review {
  id: number;
  doctorId: number;
  patientName: string;
  rating: Rating;
  comment: string;
  verified: boolean;
  createdAt: string;
}

export interface ReviewInput {
  doctorId: number;
  patientName: string;
  patientPhone: string;
  rating: number;
  comment: string;
}

export interface ReviewSummary {
  average: number;
  count: number;
  distribution: Record<Rating, number>;
}

export interface ReviewResult {
  summary: ReviewSummary;
  reviews: Review[];
}
