import { ApiError } from "@/lib/api/client";
import type { ActionFailure, FieldErrors } from "@/types/api";

export function failure(error: unknown): ActionFailure {
  if (error instanceof ApiError) {
    const fieldErrors = Object.entries(error.errors).reduce<FieldErrors>(
      (errors, [key, messages]) => ({ ...errors, [key.replace(/_([a-z])/g, (_, c: string) => c.toUpperCase())]: messages[0] }),
      {},
    );
    return { ok: false, message: error.message, fieldErrors, status: error.status };
  }

  return { ok: false, message: "Something went wrong. Please try again.", fieldErrors: {} };
}
