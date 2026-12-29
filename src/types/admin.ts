import type { Paginated } from "./api";

export interface AdminPending {
  id: number;
  name: string;
  specialty: string;
  email: string;
  registrationNumber: string;
}

export interface AdminInvoiceItem {
  label: string;
  months: number | null;
}

export type ReviewStatus = "pending" | "paid" | "approved" | "rejected";

export interface AdminInvoice {
  id: number;
  number: string;
  kind: string;
  createdAt: string;
  doctorId: number;
  doctorName: string | null;
  registrationNumber: string | null;
  phone: string | null;
  doctorStatus: string | null;
  items: AdminInvoiceItem[];
  total: number;
  method: string;
  transactionRef: string;
  senderPhone: string | null;
  bankName: string | null;
  accountName: string | null;
  accountNo: string | null;
  hasAttachment: boolean;
  status: ReviewStatus;
  note: string | null;
  reviewedAt: string | null;
}

export interface AdminClaim {
  id: number;
  kind: "claim" | "correction" | "removal";
  status: "pending" | "approved" | "rejected";
  createdAt: string;
  doctorId: number | null;
  doctorName: string;
  doctorRegistrationNumber: string | null;
  name: string;
  phone: string;
  email: string | null;
  registrationNumber: string | null;
  hasCertificate: boolean;
  message: string | null;
  note: string | null;
  reviewedAt: string | null;
}

export interface AdminUser {
  id: number;
  name: string;
  email: string | null;
  phone: string | null;
  role: string;
  isActive: boolean;
}

export interface AdminReview {
  id: number;
  patientName: string;
  doctorName: string;
  doctorSlug: string;
  rating: number;
  comment: string;
  status: "published" | "hidden";
  verified: boolean;
  createdAt: string | null;
}

export interface AdminPost {
  id: number;
  title: string;
  category: string | null;
  author: string;
  status: "draft" | "published";
}

export interface AdminSpecialty {
  id: number;
  name: string;
  nameBn: string | null;
  doctorsCount: number;
}

export interface AdminHospitalRow {
  id: number;
  name: string;
  featured: boolean;
  area: string;
  city: string;
  ownership: string;
}

export interface AdminHospitalForm {
  id: number;
  name: string;
  nameBn: string | null;
  ownership: "Government" | "Private";
  area: string;
  address: string;
  phone: string;
  emergencyPhone: string | null;
  website: string | null;
  established: number | null;
  beds: number | null;
  about: string;
  aboutBn: string | null;
  departments: string;
  featured: boolean;
}

export interface AreaOption {
  slug: string;
  label: string;
}

export interface AiValues {
  enabled: boolean;
  textEnabled: boolean;
  voiceEnabled: boolean;
  voice: string;
  assistantName: string;
  textModel: string;
  liveModel: string;
  maxResults: number;
  greetingEn: string;
  greetingBn: string;
}

export interface AiTool {
  name: string;
  description: string;
}

export interface SmsLogRow {
  id: number;
  createdAt: string;
  doctor: string;
  recipient: string;
  kind: string;
  body: string;
  segments: number;
  cost: number;
  refunded: boolean;
  status: string;
  error: string | null;
}

export interface SmsPurchaseRow {
  id: number;
  createdAt: string;
  doctorId: number | null;
  organizationId: number | null;
  ownerName: string | null;
  phone: string | null;
  amount: number;
  method: string;
  transactionRef: string;
  status: ReviewStatus;
  note: string | null;
  reviewedAt: string | null;
}

export interface SmsRateValues {
  rateNonMasking: number;
  rateMasking: number;
  minPurchase: number;
  paymentNote: string;
  bookingOtpRequired: boolean;
}

export type BillingProduct = "profile" | "appointments" | "prescriptions";
export type DiscountKind = "percent" | "fixed" | "free";

export interface PricingRow {
  product: BillingProduct;
  label: string;
  amount: number;
  term: string;
  terms: string[];
  discountType: DiscountKind | null;
  discountValue: number | null;
  discountStartsAt: string | null;
  discountEndsAt: string | null;
}

export interface PriceQuote {
  product: BillingProduct;
  term: string;
  base: number;
  final: number;
  saved: number;
  source: "none" | "discount" | "campaign";
  label: string | null;
  endsAt: string | null;
  isFree: boolean;
}

export interface CampaignItem {
  product: BillingProduct;
  type: DiscountKind;
  value: number | null;
}

export interface Campaign {
  id: number;
  name: string;
  description: string | null;
  startsAt: string;
  endsAt: string;
  isActive: boolean;
  status: "running" | "scheduled" | "ended" | "paused";
  items: CampaignItem[];
}

export type AdminPage<T> = Paginated<T>;

export type OrganizationStatus = "pending" | "active" | "suspended";

export interface AdminOrganizationRow {
  id: number;
  name: string;
  type: string;
  typeLabel: string;
  status: OrganizationStatus;
  phone: string;
  verifiedAt: string | null;
  createdAt: string | null;
  owner: { id: number; name: string; email: string; phone: string } | null;
  slug: string;
  pagePublished: boolean;
  hospital: string | null;
}
