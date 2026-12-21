import type { RxContent, RxLayout } from "@/types/prescription";
import {
  HISTORY_TABS,
  bodyMetricLines,
  breastExamLines,
  followUpText,
  gynaeExamLines,
  gynaeHistoryLines,
  historyDetail,
  vitalLines,
} from "./content";
import { DEFAULT_CUSTOM_TITLE } from "./custom-sections";

export interface HistoryLine {
  text: string;
  detail: string;
}

export interface HistoryBlock {
  key: string;
  title: string;
  lines: HistoryLine[];
}

const line = (text: string, ...details: (string | undefined)[]): HistoryLine => ({
  text: text.trim(),
  detail: details.map((detail) => detail?.trim()).filter(Boolean).join(" · "),
});

/**
 * Everything written on a prescription except its medicines, as plain text blocks for the history panel.
 * What a doctor looks back for comes first: diagnosis, tests, results and advice. Empty blocks are left out.
 */
export function historyBlocks(content: RxContent, layout: RxLayout, prescribedOn: string): HistoryBlock[] {
  const { history, followUp } = content;
  const pastHistory = HISTORY_TABS.filter((tab) => tab.key !== "investigations").flatMap((tab) =>
    (history[tab.key] ?? []).map((item) => ({ ...line(item.text, historyDetail(tab.key, item), item.note), label: tab.label })),
  );
  const customTitle = (key: string) => layout.sections.find((section) => section.key === key)?.title.trim() || DEFAULT_CUSTOM_TITLE;

  const blocks: HistoryBlock[] = [
    {
      key: "diagnoses",
      title: "Diagnosis",
      lines: content.diagnoses.map((item) => line(item.text, item.certainty === "confirmed" ? "" : item.certainty)),
    },
    { key: "tests", title: "Tests ordered", lines: content.investigations.map((item) => line(item.text, item.instruction)) },
    {
      key: "results",
      title: "Test results",
      lines: (history.investigations ?? []).map((item) =>
        line(
          [item.text.trim(), [item.result, item.unit].map((part) => part?.trim()).filter(Boolean).join(" ")].filter(Boolean).join(": "),
          historyDetail("investigations", { text: "", note: "", date: item.date }),
          item.note,
        ),
      ),
    },
    { key: "advices", title: "Advice", lines: content.advices.map((item) => line(item)) },
    { key: "followUp", title: "Follow-up", lines: [line(followUpText(followUp, prescribedOn)), ...followUp.advices.map((item) => line(item))] },
    { key: "complaints", title: "Chief complaints", lines: content.complaints.map((item) => line(item.text, item.duration, item.note)) },
    {
      key: "examinations",
      title: "On examination",
      lines: [
        ...[...vitalLines(content.vitals), ...bodyMetricLines(content.bodyMetrics)].map((item) => line(item)),
        ...content.observations.map((item) => line(item.text, item.note)),
        ...content.examinations.map((item) => line(item.text, item.value)),
        ...[...gynaeExamLines(content.gynaeExam), ...breastExamLines(content.breastExam)].map((item) => line(item)),
      ],
    },
    {
      key: "history",
      title: "Past history",
      lines: [
        ...pastHistory.filter((item) => item.text).map(({ label, text, detail }) => ({ text: `${label}: ${text}`, detail })),
        ...gynaeHistoryLines(content.gynaeHistory).map((item) => line(item)),
      ],
    },
    { key: "referrals", title: "Referred to", lines: content.referrals.map((item) => (item.name.trim() ? line(item.name, item.note) : line(item.note))) },
    { key: "specialNote", title: "Special note", lines: [line(content.specialNote)] },
    ...Object.entries(content.custom ?? {}).map(([key, items]) => ({
      key,
      title: customTitle(key),
      lines: items.map((item) => line(item.text, item.duration, item.note)),
    })),
  ];

  return blocks.map((block) => ({ ...block, lines: block.lines.filter((item) => item.text) })).filter((block) => block.lines.length > 0);
}
