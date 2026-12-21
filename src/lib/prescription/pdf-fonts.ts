import bangla from "@fontsource-variable/baloo-da-2/files/baloo-da-2-bengali-wght-normal.woff2?url";
import latin400 from "@fontsource/poppins/files/poppins-latin-400-normal.woff2?url";
import latin500 from "@fontsource/poppins/files/poppins-latin-500-normal.woff2?url";
import latin600 from "@fontsource/poppins/files/poppins-latin-600-normal.woff2?url";
import latin700 from "@fontsource/poppins/files/poppins-latin-700-normal.woff2?url";

/** The fonts of the printed sheet. Keep the names the same as `--font-sans` in `app.css`. */
const FONTS = [
  { family: "Poppins", weight: "400", url: latin400 },
  { family: "Poppins", weight: "500", url: latin500 },
  { family: "Poppins", weight: "600", url: latin600 },
  { family: "Poppins", weight: "700", url: latin700 },
  { family: "Baloo Da 2 Variable", weight: "400 800", url: bangla },
];

async function dataUrl(url: string): Promise<string> {
  const response = await fetch(url);
  if (!response.ok) throw new Error(`Font not found: ${url}`);
  const blob = await response.blob();

  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(reader.result as string);
    reader.onerror = () => reject(reader.error);
    reader.readAsDataURL(blob);
  });
}

let ready: Promise<string> | null = null;

/** `@font-face` rules with the font files inside them, because a page drawn as a picture cannot load files. */
export function fontRules(): Promise<string> {
  ready ??= Promise.all(FONTS.map(async ({ family, weight, url }) => `@font-face{font-family:"${family}";font-weight:${weight};src:url(${await dataUrl(url)}) format("woff2")}`))
    .then((rules) => rules.join("\n"))
    .catch(() => {
      ready = null;
      throw new Error("The fonts did not load, so the PDF was not made. Check your connection and try again.");
    });

  return ready;
}
