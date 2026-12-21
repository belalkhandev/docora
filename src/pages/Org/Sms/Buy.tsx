import type { ComponentProps } from "react";
import SmsBuy from "@/pages/Dashboard/Sms/Buy";

export default function OrgSmsBuy(props: ComponentProps<typeof SmsBuy>) {
  return <SmsBuy {...props} />;
}
