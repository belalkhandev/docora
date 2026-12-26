import type { Json } from "./data.ts";
import type { Page } from "./pages.ts";

const PREFIX = "docora-site-";
const IMAGES = "docora-images";
/** The empty page is kept under one name, although a clinic gets it from its own panel. */
const SHELL = "/dashboard/offline";
const APP = "src/app.tsx";
const PAGE_JSON = /(<script data-page="app" type="application\/json">)([\s\S]*?)(<\/script>)/;
/** The website's pages that open without internet. */
const KEPT_PAGES: Record<string, RegExp> = {
  "/dashboard": /^src\/pages\/Dashboard\/(Overview|Offline|Appointments\/\w+|Prescriptions\/\w+)\.tsx$/,
  "/org": /^src\/pages\/Org\/(Offline|Appointments\/\w+|Bills\/\w+)\.tsx$/,
};
const LOGOS = ["/images/icon.svg", "/images/logo.svg", "/images/logo-white.svg", "/favicon.svg", "/favicon.ico"];

interface Chunk {
  file: string;
  imports?: string[];
  dynamicImports?: string[];
  css?: string[];
  assets?: string[];
}

/** Every file that the kept pages need, from the list that the build makes. */
export function filesOf(manifest: Record<string, Chunk>, home = "/dashboard"): string[] {
  const files = new Set<string>();
  const seen = new Set<string>();
  const walk = (key: string) => {
    const chunk = manifest[key];
    if (!chunk || seen.has(key)) return;
    seen.add(key);
    // The older font files are for browsers that cannot work offline anyway.
    for (const file of [chunk.file, ...(chunk.css ?? []), ...(chunk.assets ?? [])]) if (!file.endsWith(".woff")) files.add(`/build/${file}`);
    chunk.imports?.forEach(walk);
    // The start file names all pages of the website. Only the ones that open without internet are kept.
    chunk.dynamicImports?.filter((next) => !next.startsWith("src/pages/") || KEPT_PAGES[home].test(next)).forEach(walk);
  };
  walk(APP);
  walk("src/css/app.css");
  return [...files];
}

/** The page in an answer of the website. Null for anything else. */
export function pageIn(content: string): (Page & { url: string; version: string | null }) | null {
  try {
    const page = JSON.parse(content.startsWith("{") ? content : (PAGE_JSON.exec(content)?.[2] ?? "null"));
    return page?.component ? page : null;
  } catch {
    return null;
  }
}

/** The files of the website in this browser: its programs, styles, pictures, and one empty page to put others in. */
export class Shell {
  /** The version of the website whose files are here. */
  version: string | null = null;
  /** The panel of the person who uses this browser. */
  home = "/dashboard";
  private busy: Promise<void> | null = null;

  async open(): Promise<void> {
    const html = await this.html();
    this.version = html ? (pageIn(html)?.version ?? null) : null;
  }

  private async html(): Promise<string | null> {
    const names = await this.names();
    for (const name of [PREFIX + this.version, ...names]) {
      const saved = await caches.match(SHELL, { cacheName: name, ignoreVary: true });
      if (saved) return saved.text();
    }
    return null;
  }

  /** The newest first. */
  private async names(): Promise<string[]> {
    return (await caches.keys()).filter((name) => name.startsWith(PREFIX)).reverse();
  }

  /** Gets the files of the website as it is now. The older ones stay until all of the new ones are here. */
  refresh(): Promise<void> {
    this.busy ??= this.download().finally(() => (this.busy = null));
    return this.busy;
  }

  private async download(): Promise<void> {
    const [page, manifest] = await Promise.all([fetch(`${this.home}/offline`, { headers: { Accept: "text/html" }, cache: "no-store" }), fetch("/build/manifest.json", { cache: "no-store" })]);
    if (!page.ok || page.redirected || !manifest.ok) return;
    const html = await page.text();
    const version = pageIn(html)?.version;
    if (!version) return;
    const name = PREFIX + version;
    const cache = await caches.open(name);
    const missing: string[] = [];
    for (const file of filesOf(await manifest.json(), this.home)) if (!(await cache.match(file))) missing.push(file);
    // In small groups, so a slow connection is not filled up.
    while (missing.length > 0) await cache.addAll(missing.splice(0, 8));
    // Last: a page is only used when its files are complete.
    await cache.put(SHELL, new Response(html, { headers: { "Content-Type": "text/html; charset=utf-8" } }));
    this.version = version;
    // The version before stays for pages that are still open.
    const older = (await this.names()).filter((other) => other !== name);
    await Promise.all(older.slice(1).map((other) => caches.delete(other)));
  }

  async keepImages(urls: (string | null | undefined)[]): Promise<void> {
    const cache = await caches.open(IMAGES);
    const wanted = [...LOGOS, ...urls].filter((url): url is string => typeof url === "string" && new URL(url, location.origin).origin === location.origin);
    await Promise.all(
      wanted.map(async (url) => {
        const answer = await fetch(url).catch(() => null);
        if (answer?.ok) await cache.put(url, answer);
      }),
    );
  }

  /** A program or style file never changes under the same name. */
  async file(request: Request): Promise<Response> {
    return (await caches.match(request, { ignoreVary: true })) ?? fetch(request);
  }

  async image(request: Request): Promise<Response> {
    try {
      return await fetch(request);
    } catch (error) {
      const saved = await caches.match(request.url, { ignoreVary: true });
      if (saved) return saved;
      throw error;
    }
  }

  /** The empty page with this one in it. */
  async write(page: Json): Promise<Response | null> {
    const html = await this.html();
    if (!html) return null;
    const json = JSON.stringify(page).replaceAll("<", "\\u003C").replaceAll("\u2028", "\\u2028").replaceAll("\u2029", "\\u2029");
    return new Response(html.replace(PAGE_JSON, (_, start, __, end) => start + json + end), { headers: { "Content-Type": "text/html; charset=utf-8", "Cache-Control": "no-store" } });
  }

  async clear(): Promise<void> {
    this.version = null;
    await Promise.all((await caches.keys()).filter((name) => name.startsWith(PREFIX) || name === IMAGES).map((name) => caches.delete(name)));
  }
}
