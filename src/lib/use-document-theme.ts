import { useEffect } from "react";

export function useDocumentTheme(dark: boolean) {
  useEffect(() => {
    const root = document.documentElement;
    root.classList.toggle("theme-dark", dark);

    return () => root.classList.remove("theme-dark");
  }, [dark]);
}
