import type { ComponentProps } from "react";
import SmsSend from "@/pages/Dashboard/Sms/Send";

export default function OrgSmsSend(props: ComponentProps<typeof SmsSend>) {
  return <SmsSend {...props} />;
}
