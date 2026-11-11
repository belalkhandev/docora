import { usePage } from "@inertiajs/react";
import type { ReactNode } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { settingsCrumbs } from "@/config/settings-nav";

export function SettingsHeader({ actions }: { actions?: ReactNode }) {
  const url = usePage().url;

  return <PageHeader title="Settings" crumbs={settingsCrumbs(url)} actions={actions} />;
}
