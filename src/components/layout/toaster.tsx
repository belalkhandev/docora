"use client";

import { Toaster } from "sonner";

/** Just under the 64px header, in the middle, so a message never lies on the buttons of the header. */
const BELOW_HEADER = { top: 76 };

export function AppToaster() {
  return (
    <Toaster
      position="top-center"
      offset={BELOW_HEADER}
      mobileOffset={BELOW_HEADER}
      theme="light"
      richColors
      toastOptions={{ classNames: { toast: "font-sans" } }}
    />
  );
}
