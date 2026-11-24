"use client";

import { usePathname } from "next/navigation";
import { Toaster } from "sonner";
import { routes } from "@/config/site";
import { useStoredState } from "@/lib/use-stored-state";

export function AppToaster() {
  const pathname = usePathname();
  const [theme] = useStoredState<"light" | "split" | "dark" | "mono">("panel-theme", "light");
  const inPanel = pathname.startsWith("/dashboard") || pathname.startsWith("/admin");
  const onWritePage = pathname === routes.rxWrite || pathname.startsWith(`${routes.rxWrite}/`);

  return (
    <Toaster
      position={onWritePage ? "top-center" : "top-right"}
      theme={inPanel && (theme === "dark" || theme === "mono") ? "dark" : "light"}
      richColors
      toastOptions={{ classNames: { toast: "font-sans" } }}
    />
  );
}
