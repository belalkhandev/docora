import type { ComponentProps } from "react";
import SmsLogs from "@/pages/Dashboard/Sms/Logs";

export default function OrgSmsLogs(props: ComponentProps<typeof SmsLogs>) {
  return <SmsLogs {...props} />;
}
