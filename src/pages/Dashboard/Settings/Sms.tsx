import { Head } from "@inertiajs/react";
import { SettingsHeader } from "@/components/settings/settings-header";
import { settingsPage } from "@/components/settings/settings-layout";
import { SmsSettingsForm, type SmsSettingsProps } from "@/components/sms/sms-settings-form";

export default function SmsSettings(props: SmsSettingsProps) {
  return (
    <>
      <Head title="SMS · Settings · Dashboard" />
      <SettingsHeader />
      <SmsSettingsForm {...props} />
    </>
  );
}

SmsSettings.layout = settingsPage;
