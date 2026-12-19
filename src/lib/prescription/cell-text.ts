import type { RxCell } from "@/types/prescription";

export interface CellSegment {
  text: string;
  bold?: boolean;
  italic?: boolean;
  underline?: boolean;
  color?: string;
}

export type CellBlock = "h1" | "h2" | "h3" | "p";
export type CellAlign = NonNullable<RxCell["align"]>;

export interface CellLine {
  block: CellBlock;
  segments: CellSegment[];
  align?: CellAlign;
  marker?: string;
  depth?: number;
}

const STANDALONE = ["{signature}", "{barcode}", "{qrcode}"];
const ALIGNMENTS: CellAlign[] = ["left", "center", "right"];
const BLOCKS = "h1,h2,h3,p";

export const lineText = (line: CellLine) => line.segments.map((segment) => segment.text).join("").trim();

export const standaloneToken = (line: CellLine) => STANDALONE.find((token) => token === lineText(line));

const parse = (html: string) => new DOMParser().parseFromString(html, "text/html").body;

function segmentsFromText(line: string): CellSegment[] {
  return line
    .split(/(\*\*.+?\*\*|\*.+?\*|~.+?~)/g)
    .filter(Boolean)
    .map((part) => {
      if (/^\*\*.+\*\*$/.test(part)) return { text: part.slice(2, -2), bold: true };
      if (/^\*.+\*$/.test(part)) return { text: part.slice(1, -1), italic: true };
      if (/^~.+~$/.test(part)) return { text: part.slice(1, -1), underline: true };
      return { text: part };
    });
}

function linesFromContent(content: string): CellLine[] {
  const lines = content.split(/\r?\n/).map((line): CellLine => ({ block: "p", segments: segmentsFromText(line) }));
  const first = lines.find((line) => lineText(line) && !standaloneToken(line));
  if (first) first.block = "h2";

  return lines;
}

function listPosition(block: Element) {
  const item = block.parentElement?.closest("li");
  if (!item) return {};
  let depth = 0;
  for (let list = item.closest("ul,ol"); list; list = list.parentElement?.closest("ul,ol") ?? null) depth += 1;
  if (item.firstElementChild !== block) return { depth };
  const number = [...(item.parentElement?.children ?? [])].indexOf(item) + 1;

  return { depth, marker: item.parentElement?.tagName === "OL" ? `${number}.` : "•" };
}

function linesFromHtml(html: string): CellLine[] {
  const lines: CellLine[] = [];

  function walk(node: Node, line: CellLine, style: Omit<CellSegment, "text">): CellLine {
    let current = line;

    node.childNodes.forEach((child) => {
      if (child.nodeType === Node.TEXT_NODE) {
        const text = (child.textContent ?? "").replace(/\u00a0/g, " ");
        if (text) current.segments.push({ ...style, text });
        return;
      }
      if (!(child instanceof HTMLElement)) return;
      if (child.tagName === "BR") {
        current = { ...current, segments: [], marker: undefined };
        lines.push(current);
        return;
      }
      current = walk(child, current, {
        ...style,
        ...(child.tagName === "STRONG" ? { bold: true } : {}),
        ...(child.tagName === "EM" ? { italic: true } : {}),
        ...(child.tagName === "U" ? { underline: true } : {}),
        ...(child.style.color ? { color: child.style.color } : {}),
      });
    });

    return current;
  }

  parse(html)
    .querySelectorAll<HTMLElement>(BLOCKS)
    .forEach((element) => {
      const line: CellLine = {
        block: element.tagName.toLowerCase() as CellBlock,
        segments: [],
        align: ALIGNMENTS.find((align) => align === element.style.textAlign),
        ...listPosition(element),
      };
      lines.push(line);
      walk(element, line, {});
    });

  return lines;
}

export function contentFromHtml(html: string) {
  return linesFromHtml(html)
    .map((line, index) => {
      const token = standaloneToken(line);
      if (token) return token;

      const text = line.segments
        .map(({ text, bold, italic, underline }) => {
          const marker = bold || (index > 0 && line.block !== "p") ? "**" : italic ? "*" : underline ? "~" : "";
          return marker && text.trim() ? `${marker}${text}${marker}` : text;
        })
        .join("")
        .trim();

      return line.marker && text ? `${line.marker} ${text}` : text;
    })
    .join("\n")
    .trim();
}

const usesHtml = (cell: RxCell) => Boolean(cell.html) && contentFromHtml(cell.html ?? "") === (cell.content ?? "").trim();

export function cellLinesOf(cell: RxCell): CellLine[] {
  return usesHtml(cell) ? linesFromHtml(cell.html ?? "") : linesFromContent(cell.content ?? "");
}

export function signatureAlign(cells: RxCell[]): CellAlign | null {
  const line = cells
    .filter((cell) => (cell.type ?? "text") === "text")
    .flatMap(cellLinesOf)
    .find((item) => standaloneToken(item) === "{signature}");

  return line ? (line.align ?? "right") : null;
}

function alignedHtml(html: string, align: CellAlign) {
  const body = parse(html);
  body.querySelectorAll<HTMLElement>(BLOCKS).forEach((element) => {
    if (!element.style.textAlign) element.style.textAlign = element.textContent?.trim() === "{signature}" ? "right" : align;
  });

  return body.innerHTML;
}

const escape = (text: string) => text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");

export function cellHtml(cell: RxCell): string {
  const align = cell.align ?? "left";
  if (usesHtml(cell)) return alignedHtml(cell.html ?? "", align);
  if (!cell.content) return "";

  const html = linesFromContent(cell.content).map(({ block, segments }) => {
    const inner = segments.map(({ text, bold, italic, underline }) => {
      const safe = escape(text);
      if (bold) return `<strong>${safe}</strong>`;
      if (italic) return `<em>${safe}</em>`;
      return underline ? `<u>${safe}</u>` : safe;
    });
    return `<${block}>${inner.join("")}</${block}>`;
  });

  return alignedHtml(html.join(""), align);
}

export function textCell(editorHtml: string): Pick<RxCell, "type" | "content" | "html" | "align"> {
  const html = alignedHtml(editorHtml, "left");

  return { type: "text", content: contentFromHtml(html), html, align: linesFromHtml(html)[0]?.align ?? "left" };
}
