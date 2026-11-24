import { useEffect } from "react";

export function useDocumentTheme(dark: boolean, mono = false) {
  useEffect(() => {
    const root = document.documentElement;
    root.classList.toggle("theme-dark", dark);
    root.classList.toggle("theme-mono", mono);

    return () => root.classList.remove("theme-dark", "theme-mono");
  }, [dark, mono]);
}
