"use client";

import { usePathname } from "next/navigation";
import { Toaster } from "sonner";
import { useStoredState } from "@/lib/use-stored-state";

/** Just under the 64px header, in the middle, so a message never lies on the buttons of the header. */
const BELOW_HEADER = { top: 76 };

export function AppToaster() {
  const pathname = usePathname();
  const [theme] = useStoredState<"light" | "split" | "dark">("panel-theme", "light");
  const inPanel = pathname.startsWith("/dashboard") || pathname.startsWith("/admin");

  return (
    <Toaster
      position="top-center"
      offset={BELOW_HEADER}
      mobileOffset={BELOW_HEADER}
      theme={inPanel && theme === "dark" ? "dark" : "light"}
      richColors
      toastOptions={{ classNames: { toast: "font-sans" } }}
    />
  );
}
