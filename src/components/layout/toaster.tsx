"use client";

import { usePathname } from "next/navigation";
import { Toaster } from "sonner";
import { useStoredState } from "@/lib/use-stored-state";

export function AppToaster() {
  const pathname = usePathname();
  const [theme] = useStoredState<"light" | "dark">("panel-theme", "light");
  const inPanel = pathname.startsWith("/dashboard") || pathname.startsWith("/admin");

  return (
    <Toaster
      position="top-right"
      theme={inPanel ? theme : "light"}
      richColors
      toastOptions={{ classNames: { toast: "font-sans" } }}
    />
  );
}
