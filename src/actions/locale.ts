export async function setLocale(locale: string) {
  const path = window.location.pathname.replace(/^\/bn(?=\/|$)/, "") || "/";
  window.location.assign(locale === "bn" ? `/bn${path === "/" ? "" : path}` : path);
}
