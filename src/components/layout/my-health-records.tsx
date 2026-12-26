import { HeartPulse } from "lucide-react";
import { routes } from "@/config/site";

/** Doctors and staff are patients too. They sign in there with their own mobile number, apart from their work account. */
export const myHealthRecords = { href: routes.myHealthRecords, label: "My own health records", icon: <HeartPulse />, external: true };
