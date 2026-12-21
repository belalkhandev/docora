import { usePage } from "@inertiajs/react";
import { routes } from "@/config/site";

export interface SmsPaths {
  overview: string;
  logs: string;
  buy: string;
  send: string;
  settings: string;
}

const doctorPaths: SmsPaths = {
  overview: routes.dashboardSms,
  logs: routes.dashboardSmsLogs,
  buy: routes.dashboardSmsBuy,
  send: routes.dashboardSmsSend,
  settings: routes.dashboardSmsSettings,
};

const orgPaths: SmsPaths = {
  overview: routes.orgSms,
  logs: `${routes.orgSms}/logs`,
  buy: `${routes.orgSms}/buy`,
  send: `${routes.orgSms}/send`,
  settings: `${routes.orgSms}/settings`,
};

export function useSmsPanel() {
  const isOrganization = usePage().url.startsWith(routes.orgSms);

  return { isOrganization, paths: isOrganization ? orgPaths : doctorPaths, suffix: isOrganization ? "Organization" : "Dashboard" };
}
