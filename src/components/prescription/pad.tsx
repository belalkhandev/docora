import { useEffect, useLayoutEffect, useRef, useState, type CSSProperties, type ReactNode } from "react";
import { createPortal } from "react-dom";
import { bodyMetricLines, breastExamLines, followUpText, gynaeExamLines, gynaeHistoryLines, historyGroups, stepText, vitalLines } from "@/lib/prescription/content";
import { patientCellStyle, patientFieldsOf, patientGapOf, patientLabelOf, patientValue } from "@/lib/prescription/patient";
import { genericStyle, medicineMarker, medicineName, medicineOptions } from "@/lib/prescription/medicine-options";
import { customItemParts, customItems, customOptions, isCustomKey } from "@/lib/prescription/custom-sections";
import { DEFAULT_SECTION_STYLE } from "@/lib/prescription/defaults";
import { sectionMargin, spaceOf, spacingStyle } from "@/lib/prescription/section-spacing";
import { RX_STEP_TRACKS, RxStepLine } from "@/components/prescription/step-line";
import type {
  RxBullet,
  RxContent,
  RxLayout,
  RxPatient,
  RxPrintLayout,
  RxSectionLayout,
  RxSectionStyle,
} from "@/types/prescription";
import type { PadContext } from "./cells";
import {
  INK,
  MUTED,
  FooterSpace,
  SheetFooter,
  SheetHeader,
  SheetSignature,
  isOwnPad,
  paperDims,
  type SheetChamber,
  type SheetDoctor,
} from "./sheet";

export { DEFAULT_SECTION_STYLE };

export function sectionStyle(section: RxSectionLayout): RxSectionStyle {
  return { ...DEFAULT_SECTION_STYLE, ...section.style };
}

interface PadProps {
  doctor: SheetDoctor;
  chamber: SheetChamber | null;
  layout: RxLayout;
  print: RxPrintLayout;
  patient: RxPatient | null;
  date: string;
  number?: string | null;
  reference?: string | null;
  verifyUrl?: string | null;
  content: RxContent;
  hideChrome?: boolean;
  zoom?: number;
}

const muted = (text: string) => <span style={{ color: MUTED }}>{text}</span>;

const MM_TO_PX = 96 / 25.4;

function List({ bullet, twoColumns = false, children }: { bullet: RxBullet; twoColumns?: boolean; children: ReactNode }) {
  const style: CSSProperties =
    bullet === "none"
      ? { listStyle: "none", paddingLeft: 0 }
      : { listStyle: bullet === "number" ? "decimal" : "disc", paddingLeft: "1.3em" };

  return (
    <ul
      style={twoColumns ? { ...style, columnCount: 2, columnGap: bullet === "none" ? "1em" : "2em" } : style}
      className={twoColumns ? "marker:text-slate-400 [&>li]:mb-[0.25em] [&>li]:break-inside-avoid" : "space-y-[0.25em] marker:text-slate-400"}
    >
      {children}
    </ul>
  );
}

interface TextBox {
  width: string;
  fontSize: number;
}

function FittedSection({ height, box, render }: { height: number; box: TextBox; render: (twoColumns: boolean) => ReactNode }) {
  const probe = useRef<HTMLDivElement>(null);
  const [mounted, setMounted] = useState(false);
  const [twoColumns, setTwoColumns] = useState(false);

  const measure = () => {
    const needed = probe.current?.offsetHeight ?? 0;
    if (needed > 0) setTwoColumns(needed > height * MM_TO_PX + 1);
  };

  useLayoutEffect(measure);

  useEffect(() => {
    let active = true;
    setMounted(true);
    void document.fonts.ready.then(() => {
      if (active) measure();
    });

    return () => {
      active = false;
    };
  }, []);

  return (
    <>
      {render(twoColumns)}
      {mounted
        ? createPortal(
            <div
              ref={probe}
              aria-hidden="true"
              style={{ width: box.width, fontSize: `${box.fontSize}pt`, lineHeight: 1.45 }}
              className="rx-pad pointer-events-none invisible fixed left-0 top-0 print:hidden"
            >
              {render(false)}
            </div>,
            document.body,
          )
        : null}
    </>
  );
}

function PadSection({
  section,
  content,
  date,
  box,
}: {
  section: RxSectionLayout;
  content: RxContent;
  date: string;
  box: TextBox | null;
}) {
  const style = sectionStyle(section);
  const height = box ? section.height || 0 : 0;
  const frame = (minHeight: string | undefined, children: ReactNode) => (
    <div className={section.print === false ? "rx-no-print flow-root" : "flow-root"}>
      <div className="flow-root" style={{ marginBottom: `${style.gap}px`, ...spacingStyle(style, "section"), minHeight }}>
        {children}
      </div>
    </div>
  );

  if (section.key === "medicines") {
    const medicineSettings = medicineOptions(section.medicine);

    return frame(
      height > 0 ? `${height}mm` : "16em",
      <>
        <p data-rx-title style={{ color: style.color, fontSize: "2em", ...spacingStyle(style, "title") }} className="font-serif font-bold leading-none">
          ℞
        </p>
        {/* Columns: the number, the dose line tracks, the rest of the width. */}
        <ol className="mt-[0.7em] grid" style={{ gridTemplateColumns: `auto ${RX_STEP_TRACKS} 1fr`, ...spacingStyle(style, "content") }}>
          {content.medicines.map((medicine, index) => (
            <li key={index} className="col-span-full grid grid-cols-subgrid items-start py-[0.5em] first:pt-0">
              {medicineSettings.bullet === "none" ? (
                <span />
              ) : (
                <span className="pr-[0.5em]" style={{ color: MUTED }}>
                  {medicineMarker(medicineSettings.bullet, index)}
                </span>
              )}
              <div className="col-span-4 grid grid-cols-subgrid">
                <p className="col-span-full font-semibold">
                  {medicineName(medicine, medicineSettings.showForm)}{" "}
                  {medicineSettings.showGeneric && medicine.generic ? (
                    <span style={genericStyle(medicineSettings, MUTED)}>({medicine.generic})</span>
                  ) : null}
                </p>
                {medicine.steps
                  .filter((step) => stepText(step))
                  .map((step, stepIndex) => (
                    <RxStepLine key={stepIndex} step={step} style={{ color: MUTED }} />
                  ))}
                {medicine.note ? (
                  <p style={{ color: MUTED }} className="col-span-full italic">
                    {medicine.note}
                  </p>
                ) : null}
              </div>
            </li>
          ))}
        </ol>
      </>,
    );
  }

  let body: ReactNode = null;
  let empty = true;
  let grouped = false;

  if (section.key === "complaints") {
    empty = content.complaints.length === 0;
    body = content.complaints.map((item, index) => (
      <li key={index}>
        {item.text} {item.duration ? muted(item.duration) : null}
        {item.note ? muted(` - ${item.note}`) : null}
      </li>
    ));
  } else if (section.key === "history") {
    const groups = historyGroups(content.history);
    const gynaeLines = gynaeHistoryLines(content.gynaeHistory);
    empty = groups.length === 0 && gynaeLines.length === 0;
    grouped = true;
    body = [...groups.map((group) => (
      <div key={group.key} className="mb-[0.5em] last:mb-0">
        <p className="font-semibold">{group.label}</p>
        <List bullet={style.bullet}>
          {group.items.map((item, index) => (
            <li key={index}>
              {item.text} {item.detail ? muted(`- ${item.detail}`) : null} {item.note ? muted(`(${item.note})`) : null}
            </li>
          ))}
        </List>
      </div>
    )),
      ...(gynaeLines.length > 0
        ? [
            <div key="gynecology" className="mb-[0.5em] last:mb-0">
              <p className="font-semibold">Gynecology</p>
              <List bullet={style.bullet}>
                {gynaeLines.map((line, index) => (
                  <li key={index}>{line}</li>
                ))}
              </List>
            </div>,
          ]
        : []),
    ];
  } else if (section.key === "examinations") {
    const vitals = [...vitalLines(content.vitals), ...bodyMetricLines(content.bodyMetrics)];
    const specialty = [...gynaeExamLines(content.gynaeExam), ...breastExamLines(content.breastExam)];
    empty = vitals.length + content.observations.length + content.examinations.length + specialty.length === 0;
    body = (
      <>
        {vitals.map((line) => (
          <li key={line}>{line}</li>
        ))}
        {content.observations.map((item, index) => (
          <li key={`observation-${index}`}>
            {item.text}
            {item.note ? muted(`: ${item.note}`) : null}
          </li>
        ))}
        {content.examinations.map((item, index) => (
          <li key={index}>
            {item.text}
            {item.value ? muted(`: ${item.value}`) : null}
          </li>
        ))}
        {specialty.map((line, index) => (
          <li key={`specialty-${index}`}>{line}</li>
        ))}
      </>
    );
  } else if (section.key === "diagnoses") {
    empty = content.diagnoses.length === 0;
    body = content.diagnoses.map((item, index) => (
      <li key={index}>
        {item.text} {item.certainty !== "confirmed" ? muted(`(${item.certainty})`) : null}
      </li>
    ));
  } else if (section.key === "investigations") {
    empty = content.investigations.length === 0;
    body = content.investigations.map((item, index) => (
      <li key={index}>
        {item.text} {item.instruction ? muted(`(${item.instruction})`) : null}
      </li>
    ));
  } else if (section.key === "advices") {
    empty = content.advices.length === 0;
    body = content.advices.map((item, index) => <li key={index}>{item}</li>);
  } else if (isCustomKey(section.key)) {
    const options = customOptions(section.custom);
    const items = customItems(content, section.key).filter((item) => item.text.trim());
    empty = items.length === 0;
    body = items.map((item, index) => {
      const { text, extras } = customItemParts(item, options);

      return (
        <li key={index} style={options.textarea ? { whiteSpace: "pre-line" } : undefined}>
          {text}
          {extras.map((extra, extraIndex) => (
            <span key={extraIndex} style={{ color: MUTED }}>
              {` - ${extra}`}
            </span>
          ))}
        </li>
      );
    });
  } else if (section.key === "referred") {
    const referrals = content.referrals.filter((item) => item.name.trim() || item.note.trim());
    empty = referrals.length === 0;
    body = referrals.map((item, index) => (
      <li key={index}>
        {item.name} {item.note ? muted(`${item.name ? "- " : ""}${item.note}`) : null}
      </li>
    ));
  } else if (section.key === "specialNote") {
    empty = !content.specialNote.trim();
    body = empty ? null : <li className="whitespace-pre-line">{content.specialNote}</li>;
  } else if (section.key === "followUp") {
    const text = followUpText(content.followUp, date);
    const advices = content.followUp.advices.filter((advice) => advice.trim() !== "");
    empty = !text && advices.length === 0;
    body = empty ? null : (
      <li>
        {text} {advices.length > 0 ? muted(`${text ? "- " : ""}${advices.join(", ")}`) : null}
      </li>
    );
  }

  if (empty && height === 0) return null;

  const written = (twoColumns: boolean) =>
    empty ? null : (
      <>
        <p
          data-rx-title
          style={{
            color: style.color,
            fontSize: `${style.size}pt`,
            fontWeight: style.bold ? 700 : 400,
            fontStyle: style.italic ? "italic" : "normal",
            textDecoration: style.underline ? "underline" : "none",
            ...spacingStyle(style, "title"),
          }}
          className="mb-[0.5em] pb-[0.2em] uppercase"
        >
          {section.title}
        </p>
        <div className="flow-root">
          <div className="flow-root" style={spacingStyle(style, "content")}>
            {grouped ? (
              body
            ) : (
              <List bullet={style.bullet} twoColumns={twoColumns}>
                {body}
              </List>
            )}
          </div>
        </div>
      </>
    );

  const inside = (side: "top" | "right" | "bottom" | "left") => spaceOf(style, "section", "padding", side) ?? 0;
  const sideSpace = inside("left") + inside("right") + sectionMargin(style, "left") + sectionMargin(style, "right");

  return frame(
    height > 0 ? `${height}mm` : undefined,
    section.key === "investigations" && height > 0 && box ? (
      <FittedSection
        height={height - (inside("top") + inside("bottom")) * 25.4}
        box={{ ...box, width: `calc(${box.width} - ${sideSpace}in)` }}
        render={written}
      />
    ) : (
      written(false)
    ),
  );
}

export function PrescriptionPad({
  doctor,
  chamber,
  layout,
  print,
  patient,
  date,
  number = null,
  reference = null,
  verifyUrl = null,
  content,
  hideChrome = false,
  zoom,
}: PadProps) {
  const paper = paperDims(print);
  const visible = layout.sections.filter((section) => section.visible);
  const single = !visible.some((section) => section.column === "left") || !visible.some((section) => section.column === "right");
  const left = single ? visible : visible.filter((section) => section.column === "left");
  const right = single ? [] : visible.filter((section) => section.column === "right");
  const { margins } = print;
  const textWidth = paper.width - margins.left - margins.right;
  const ownPad = isOwnPad(print);
  const leftBox: TextBox | null = ownPad
    ? { width: single ? `${textWidth}mm` : `calc(${(textWidth * layout.leftWidth) / 100}mm - 1.2em)`, fontSize: print.fontSize }
    : null;
  const rightBox: TextBox | null = ownPad
    ? { width: `calc(${(textWidth * (100 - layout.leftWidth)) / 100}mm - 1.4em)`, fontSize: print.fontSize }
    : null;
  const context: PadContext = { doctor, chamber, number, reference, verifyUrl, dated: date };

  const header = hideChrome ? (
    <div style={{ height: `${print.headerSpace}mm` }} />
  ) : (
    <SheetHeader doctor={doctor} chamber={chamber} print={print} context={context} />
  );
  const footer = hideChrome ? <FooterSpace print={print} /> : <SheetFooter print={print} context={context} signatureLine={layout.signatureLine} />;
  const footerVars = {
    "--rx-w": `${paper.width}mm`,
    "--rx-pl": `${margins.left}mm`,
    "--rx-pr": `${margins.right}mm`,
    "--rx-pb": `${margins.bottom}mm`,
  } as CSSProperties;

  return (
    <div
      className="rx-print rx-pad"
      style={{
        width: `${paper.width}mm`,
        padding: `0 ${margins.right}mm 0 ${margins.left}mm`,
        fontSize: `${print.fontSize}pt`,
        lineHeight: 1.45,
        color: INK,
        background: "#ffffff",
        zoom,
      }}
    >
      <table style={{ width: "100%", height: `${paper.height}mm`, borderCollapse: "collapse" }}>
        <thead>
          <tr>
            <td style={{ padding: `${margins.top}mm 0 0` }}>
              {header}
              <div
                style={{
                  borderTop: `1px solid ${MUTED}`,
                  borderBottom: `1px solid ${MUTED}`,
                  ...(print.patientSpaceTop !== undefined ? { marginTop: `${print.patientSpaceTop}in` } : {}),
                }}
                className="mt-[0.8em] px-[0.5em] py-[0.5em]"
              >
                {patient ? (
                  <div className="flex flex-wrap" style={{ columnGap: `${patientGapOf(print)}in`, rowGap: `${patientGapOf(print) / 2}in` }}>
                    {patientFieldsOf(print).map((field) => {
                      const cell = patientCellStyle(print, field);

                      return (
                        <div key={field} style={cell.slot} className="min-w-0">
                          <div style={cell.box} className={cell.fixed ? "break-words" : "whitespace-nowrap"}>
                            <span className="font-semibold">{patientLabelOf(print, field)}:</span> {patientValue(field, patient, date, number, print) || "—"}
                          </div>
                        </div>
                      );
                    })}
                  </div>
                ) : null}
              </div>
              <div
                aria-hidden="true"
                style={{ height: print.patientSpaceBottom !== undefined ? `${print.patientSpaceBottom}in` : "1em" }}
              />
            </td>
          </tr>
        </thead>
        <tbody>
          <tr style={{ height: "100%" }}>
            <td style={{ padding: 0, verticalAlign: "top" }}>
              <div className="flex flex-col" style={{ height: "100%", minHeight: "100%" }}>
                <div className="flex flex-1">
                  <div data-rx-column style={{ width: single ? "100%" : `${layout.leftWidth}%` }} className={single ? "" : "pr-[1.2em]"}>
                    {left.map((section) => (
                      <PadSection key={section.key} section={section} content={content} date={date} box={leftBox} />
                    ))}
                  </div>
                  {!single && layout.divider ? <div style={{ background: MUTED }} className="mb-[1em] w-px shrink-0 self-stretch" /> : null}
                  {!single ? (
                    <div data-rx-column className="flex flex-1 flex-col pl-[1.4em]">
                      <div>
                        {right.map((section) => (
                          <PadSection key={section.key} section={section} content={content} date={date} box={rightBox} />
                        ))}
                      </div>
                      <SheetSignature doctor={doctor} print={print} line={layout.signatureLine} />
                    </div>
                  ) : null}
                </div>

                {single ? <SheetSignature doctor={doctor} print={print} line={layout.signatureLine} /> : null}
              </div>
            </td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <td style={{ padding: `0 0 ${margins.bottom}mm` }}>
              <div className="rx-foot-fixed" style={footerVars}>
                {footer}
              </div>
              <div className="rx-foot-spacer" aria-hidden="true">
                {footer}
              </div>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  );
}
