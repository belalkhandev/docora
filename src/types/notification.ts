import type { AppointmentStatus } from "@/types/appointment";

export interface AppointmentNotification {
  id: string;
  read: boolean;
  patientName: string;
  status: AppointmentStatus;
  chamberName: string;
  doctorName: string | null;
  date: string;
  createdAt: string;
  url: string;
}

export interface NotificationFeed {
  items: AppointmentNotification[];
  unread: number;
}

export interface RealtimeConfig {
  key: string;
  host: string;
  port: number;
  tls: boolean;
}

/** Shared with every panel page; null when the person cannot see appointments. */
export interface NotificationBellConfig {
  list_url: string;
  channel: string;
  realtime: RealtimeConfig | null;
}
