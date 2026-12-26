import { failure } from "@/lib/actions";
import { api, submitForm, upload } from "@/lib/api/client";
import { routes } from "@/config/site";
import type { ActionResult } from "@/types/api";
import type { PaymentForm } from "@/types/billing";

export async function startFreeMonth(): Promise<ActionResult> {
  try {
    await submitForm(`${routes.dashboardBilling}/trial`, "POST", new FormData());
    return { ok: true, message: "Your free month is requested." };
  } catch (error) {
    return failure(error);
  }
}

/** Asks the server for the EPS payment page and goes there. */
export async function payOnline(path: string, body: Record<string, unknown>): Promise<ActionResult> {
  try {
    const { redirect_url } = await api<{ redirect_url: string }>(path, { method: "POST", body, raw: true });
    window.location.assign(redirect_url);
    return { ok: true, message: "Opening the secure payment page…" };
  } catch (error) {
    return failure(error);
  }
}

export async function submitPayment(features: string[], months: number, form: PaymentForm): Promise<ActionResult> {
  try {
    const body = new FormData();
    features.forEach((feature) => body.append("features[]", feature));
    body.append("months", String(months));

    if (form.method === "eps") {
      const { redirect_url } = await upload<{ redirect_url: string }>(`${routes.dashboardBilling}/online`, body);
      window.location.assign(redirect_url);
      return { ok: true, message: "Opening the secure payment page…" };
    }

    body.append("method", form.method);
    body.append("transaction_ref", form.reference.trim());
    if (form.method === "bank") {
      body.append("bank_name", form.bankName.trim());
      body.append("account_name", form.accountName.trim());
      body.append("account_no", form.accountNo.trim());
    } else if (form.senderPhone.trim()) {
      body.append("sender_phone", form.senderPhone.trim());
    }
    if (form.attachment) body.append("attachment", form.attachment);

    await submitForm(routes.dashboardBilling, "POST", body);
    return { ok: true, message: "Payment sent. We will confirm it shortly." };
  } catch (error) {
    return failure(error);
  }
}
