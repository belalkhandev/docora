import { buildPdf } from "./pdf-file";
import { fontRules } from "./pdf-fonts";

interface Block {
  top: number;
  bottom: number;
}

const MM_TO_PX = 96 / 25.4;

/** About 290 dpi, sharp enough to print. */
const SCALE = 3;

/** The largest picture an iPhone or iPad can hold, in pixels. */
const MAX_PIXELS = 16_000_000;

/** Lines of text may overlap by a hair, mostly in Bangla, so their edges are trimmed before looking for a gap. */
const LINE_TRIM = 0.08;

/** The strip just left of the second column that holds the line between the columns. */
const DIVIDER = 2;

/**
 * Where each page starts in a column `length` tall, with `room` for it on a page. A block moves to the next page
 * rather than being cut in two, unless it is taller than a whole page.
 */
export function pageStarts(blocks: Block[], length: number, room: number): number[] {
  const starts = [0];

  for (let start = 0; length - start > room + 1; starts.push(start)) {
    let cut = start + room;
    for (;;) {
      const split = blocks.filter((block) => block.top > start && block.top < cut && block.bottom > cut && block.bottom - block.top <= room);
      if (split.length === 0) break;
      cut = Math.min(...split.map((block) => block.top));
    }
    start = cut;
  }

  return starts;
}

/**
 * Everything in `body` that must stay in one piece: list items (one medicine with its doses), the signature with its name,
 * lines of text, pictures, and a section title with the first item under it.
 */
function blocksOf(body: HTMLElement): (Block & { middle: number })[] {
  const origin = body.getBoundingClientRect().top;
  const block = (rect: DOMRect, trim = 0) => ({
    top: rect.top - origin + rect.height * trim,
    bottom: rect.bottom - origin - rect.height * trim,
    middle: rect.left + rect.width / 2,
  });
  const blocks = [...body.querySelectorAll("li, img, svg, [data-rx-keep]")].map((element) => block(element.getBoundingClientRect()));
  for (const title of body.querySelectorAll("[data-rx-title]")) {
    const item = title.parentElement?.querySelector("li") ?? title.nextElementSibling;
    const top = block(title.getBoundingClientRect());
    if (item) blocks.push({ ...top, bottom: block(item.getBoundingClientRect()).bottom });
  }
  const texts = document.createTreeWalker(body, NodeFilter.SHOW_TEXT);
  const range = document.createRange();

  while (texts.nextNode()) {
    range.selectNodeContents(texts.currentNode);
    for (const rect of range.getClientRects()) blocks.push(block(rect, LINE_TRIM));
  }

  return blocks.filter((item) => item.bottom > item.top);
}

async function imagesReady(root: HTMLElement): Promise<void> {
  await Promise.all(
    [...root.querySelectorAll("img")].map((image) =>
      image.decode().catch(() => {
        throw new Error("A picture on this prescription did not load, so the PDF was not made. Check your connection and try again.");
      }),
    ),
  );
}

async function jpegOf(canvas: HTMLCanvasElement): Promise<Uint8Array> {
  const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, "image/jpeg", 0.85));
  if (!blob) throw new Error("Could not make the PDF.");

  return new Uint8Array(await blob.arrayBuffer());
}

/**
 * Makes a PDF of a prescription sheet (`PrescriptionPad`) that is on the page, drawn by the browser itself so it looks
 * like the printout. The header and footer repeat on every page, as they do in print.
 */
export async function prescriptionPdf(sheet: HTMLElement, paper: { width: number; height: number }, title: string): Promise<Blob> {
  const { domToCanvas } = await import("modern-screenshot");
  const [cssText] = await Promise.all([fontRules(), document.fonts.ready, imagesReady(sheet)]);

  const table = sheet.querySelector("table");
  const [head, body, foot] = [table?.tHead, table?.tBodies[0], table?.tFoot];
  if (!head || !body || !foot) throw new Error("Could not make the PDF.");

  const box = sheet.getBoundingClientRect();
  const headHeight = head.getBoundingClientRect().height;
  const footBox = foot.getBoundingClientRect();
  const bodyBox = body.getBoundingClientRect();
  const pageHeight = paper.height * MM_TO_PX;
  const room = pageHeight - headHeight - footBox.height;
  if (room < pageHeight / 10) throw new Error("The header and footer leave no space for the prescription. Make them smaller in the print layout.");

  /** The columns break on their own, like in print, so a gap in one does not have to line up with the other. */
  const edges = [...body.querySelectorAll("[data-rx-column]")].map((column) => column.getBoundingClientRect().left);
  const blocks = blocksOf(body);
  const columns = (edges.length > 1 ? edges : [box.left]).map((left, index, all) => {
    const from = index === 0 ? box.left : left;
    const to = index + 1 < all.length ? all[index + 1] - DIVIDER : box.right;
    const starts = pageStarts(blocks.filter((block) => block.middle >= from && block.middle < to), bodyBox.height, room);

    return { x: from - box.left, width: to - from, starts };
  });

  const scale = Math.min(SCALE, Math.sqrt(MAX_PIXELS / (box.width * box.height)));
  const picture = await domToCanvas(sheet, { scale, width: box.width, height: box.height, backgroundColor: "#ffffff", font: { cssText } });
  const count = Math.max(...columns.map((column) => column.starts.length));
  const lastHeight = Math.max(...columns.filter((column) => column.starts.length === count).map((column) => bodyBox.height - column.starts[count - 1]));
  const pages = [];

  for (let index = 0; index < count; index++) {
    const page = document.createElement("canvas");
    page.width = Math.round(box.width * scale);
    page.height = Math.round(pageHeight * scale);
    const context = page.getContext("2d");
    if (!context) throw new Error("Could not make the PDF.");
    context.fillStyle = "#ffffff";
    context.fillRect(0, 0, page.width, page.height);

    const copy = (x: number, fromY: number, width: number, height: number, toY: number) => {
      const [left, top, right, bottom] = [x, fromY, x + width, fromY + height].map((value) => Math.round(value * scale));
      if (right > left && bottom > top) context.drawImage(picture, left, top, right - left, bottom - top, left, Math.round(toY * scale), right - left, bottom - top);
    };

    copy(0, 0, box.width, headHeight, 0);
    for (const { x, width, starts } of columns) {
      const start = starts[index];
      if (start === undefined) continue;
      copy(x, bodyBox.top - box.top + start, width, (starts[index + 1] ?? bodyBox.height) - start, headHeight);
    }
    for (const { x } of columns.slice(1)) copy(x - DIVIDER, bodyBox.top - box.top, DIVIDER, index < count - 1 ? room : lastHeight, headHeight);
    copy(0, footBox.top - box.top, box.width, footBox.height, pageHeight - footBox.height);
    pages.push({ jpeg: await jpegOf(page), width: page.width, height: page.height });
  }

  return buildPdf(pages, paper, title);
}
