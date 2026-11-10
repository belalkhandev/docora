import { routes } from "@/config/site";

export const prescriptionSettingsItems = [
  { href: routes.rxLayout, label: "Writing layout" },
  { href: routes.rxPrintLayout, label: "Print setup" },
  { href: routes.rxPresets, label: "Quick presets" },
] as const;

export const settingsSections = [
  { href: routes.dashboardSettings, label: "General" },
  { href: routes.dashboardSmsSettings, label: "SMS" },
  { href: routes.dashboardDevices, label: "Desktop devices" },
];

export function isPrescriptionSettingsPath(path: string) {
  return prescriptionSettingsItems.some((item) => path === item.href || path.startsWith(`${item.href}/`));
}

export function settingsCrumbs(path: string) {
  const item = prescriptionSettingsItems.find((entry) => path === entry.href || path.startsWith(`${entry.href}/`));
  if (item) return ["Settings", "Prescription", item.label];

  const section = settingsSections.find((entry) => path === entry.href);
  return section ? ["Settings", section.label] : ["Settings"];
}
