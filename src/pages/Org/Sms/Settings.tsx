import { Head } from "@inertiajs/react";
import { PageHeader } from "@/components/layout/page-header";
import { SmsMenu } from "@/components/sms/sms-menu";
import { SmsSettingsForm, type SmsSettingsProps } from "@/components/sms/sms-settings-form";

export default function OrgSmsSettings(props: SmsSettingsProps) {
  return (
    <>
      <Head title="SMS settings · Organization" />
      <PageHeader title="SMS settings" actions={<SmsMenu />} />
      <SmsSettingsForm {...props} />
    </>
  );
}
