import { failure } from "@/lib/actions";
import { submit } from "@/lib/api/client";
import { routes } from "@/config/site";
import type { ActionResult } from "@/types/api";

export async function submitPayment(
  features: string[],
  months: number,
  method: string,
  reference: string,
): Promise<ActionResult> {
  try {
    await submit(routes.dashboardBilling, "POST", { features, months, method, transaction_ref: reference });
    return { ok: true, message: "Payment sent. We will confirm it shortly." };
  } catch (error) {
    return failure(error);
  }
}
