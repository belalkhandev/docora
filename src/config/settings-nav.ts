import { routes } from "@/config/site";

export const prescriptionSettingsItems = [
  { href: routes.rxLayout, label: "Writing layout" },
  { href: routes.rxPrintLayout, label: "Print setup" },
  { href: routes.rxPresets, label: "Quick presets" },
] as const;

export const printSettingsTabs = [
  { key: "setup", label: "Page setup" },
  { key: "header", label: "Header section" },
  { key: "footer", label: "Footer section" },
  { key: "patient", label: "Patient section" },
] as const;

export type PrintTab = (typeof printSettingsTabs)[number]["key"];

export const printTabHref = (tab: PrintTab) => (tab === "setup" ? routes.rxPrintLayout : `${routes.rxPrintLayout}?tab=${tab}`);

export function printTabFromUrl(url: string): PrintTab {
  const value = new URLSearchParams(url.split("?")[1] ?? "").get("tab");

  return printSettingsTabs.find((item) => item.key === value)?.key ?? "setup";
}

export const settingsSections = [
  { href: routes.dashboardSettings, label: "General" },
  { href: routes.dashboardSmsSettings, label: "SMS" },
  { href: routes.dashboardDevices, label: "Desktop devices" },
];

export function isPrescriptionSettingsPath(path: string) {
  return prescriptionSettingsItems.some((item) => path === item.href || path.startsWith(`${item.href}/`));
}

export function settingsCrumbs(url: string) {
  const path = url.split("?")[0].replace(/\/$/, "");
  const item = prescriptionSettingsItems.find((entry) => path === entry.href || path.startsWith(`${entry.href}/`));
  if (item?.href === routes.rxPrintLayout) {
    const tab = printSettingsTabs.find((entry) => entry.key === printTabFromUrl(url));

    return ["Settings", "Prescription", item.label, tab?.label ?? "Page setup"];
  }
  if (item) return ["Settings", "Prescription", item.label];

  const section = settingsSections.find((entry) => path === entry.href);
  return section ? ["Settings", section.label] : ["Settings"];
}
