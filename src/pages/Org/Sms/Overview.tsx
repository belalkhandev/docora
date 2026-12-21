import type { ComponentProps } from "react";
import SmsOverview from "@/pages/Dashboard/Sms/Overview";

export default function OrgSmsOverview(props: ComponentProps<typeof SmsOverview>) {
  return <SmsOverview {...props} />;
}
