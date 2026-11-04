import { router } from "@inertiajs/react";
import { toast } from "sonner";
import type { ActionResult } from "@/types/api";

export function toastAction<T>(promise: Promise<ActionResult<T>>, loading: string) {
  const id = toast.loading(loading);

  return promise
    .then((result) => {
      if (result.ok) {
        toast.success(result.message, { id });
        router.reload({ async: true });
      } else toast.error(Object.values(result.fieldErrors)[0] ?? result.message, { id });
      return result;
    })
    .catch((error: unknown) => {
      toast.error("Something went wrong. Please try again.", { id });
      throw error;
    });
}
