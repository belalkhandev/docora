interface PdfPage {
  jpeg: Uint8Array;
  width: number;
  height: number;
}

const POINTS_PER_MM = 72 / 25.4;

/** Text as a PDF string that can hold any language, including Bangla. */
const pdfText = (value: string) => `<FEFF${Array.from({ length: value.length }, (_, index) => value.charCodeAt(index).toString(16).padStart(4, "0")).join("")}>`;

/** A PDF file with one picture filling each page. `paper` is in millimetres. */
export function buildPdf(pages: PdfPage[], paper: { width: number; height: number }, title: string): Blob {
  const encoder = new TextEncoder();
  const parts: Uint8Array<ArrayBuffer>[] = [];
  const offsets: number[] = [];
  let size = 0;

  const write = (part: string | Uint8Array) => {
    const bytes = typeof part === "string" ? encoder.encode(part) : new Uint8Array(part);
    parts.push(bytes);
    size += bytes.length;
  };
  const object = (dictionary: string, stream?: Uint8Array) => {
    offsets.push(size);
    write(`${offsets.length} 0 obj\n${dictionary}\n`);
    if (stream) {
      write("stream\n");
      write(stream);
      write("\nendstream\n");
    }
    write("endobj\n");
  };

  const width = (paper.width * POINTS_PER_MM).toFixed(2);
  const height = (paper.height * POINTS_PER_MM).toFixed(2);
  const draw = encoder.encode(`q ${width} 0 0 ${height} 0 0 cm /Page Do Q`);
  /** Objects 1 to 3 describe the file, then each page takes three: the page, its drawing and its picture. */
  const first = (index: number) => 4 + index * 3;

  write("%PDF-1.4\n");
  write(new Uint8Array([0x25, 0xe2, 0xe3, 0xcf, 0xd3, 0x0a]));
  object("<< /Type /Catalog /Pages 2 0 R >>");
  object(`<< /Type /Pages /Count ${pages.length} /Kids [${pages.map((_, index) => `${first(index)} 0 R`).join(" ")}] >>`);
  object(`<< /Title ${pdfText(title)} /Producer (Docora) >>`);
  pages.forEach((page, index) => {
    const id = first(index);
    object(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${width} ${height}] /Contents ${id + 1} 0 R /Resources << /XObject << /Page ${id + 2} 0 R >> >> >>`);
    object(`<< /Length ${draw.length} >>`, draw);
    object(
      `<< /Type /XObject /Subtype /Image /Width ${page.width} /Height ${page.height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${page.jpeg.length} >>`,
      page.jpeg,
    );
  });

  const table = size;
  write(`xref\n0 ${offsets.length + 1}\n0000000000 65535 f \n${offsets.map((offset) => `${String(offset).padStart(10, "0")} 00000 n \n`).join("")}`);
  write(`trailer\n<< /Size ${offsets.length + 1} /Root 1 0 R /Info 3 0 R >>\nstartxref\n${table}\n%%EOF\n`);

  return new Blob(parts, { type: "application/pdf" });
}
