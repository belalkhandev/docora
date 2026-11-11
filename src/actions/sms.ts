import { failure } from "@/lib/actions";
import { submit } from "@/lib/api/client";
import { routes } from "@/config/site";
import type { ActionResult } from "@/types/api";
import type { SmsType } from "@/types/sms";

async function run(task: () => Promise<void>, message: string): Promise<ActionResult> {
  try {
    await task();
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

export const sendSms = (patientIds: number[], numbers: string[], body: string, count: number) =>
  run(
    () =>
      submit(routes.dashboardSmsSend, "POST", {
        patient_ids: patientIds,
        numbers,
        body,
      }),
    count === 1 ? "SMS queued." : `${count.toLocaleString("en")} SMS queued.`,
  );

export const requestSmsPurchase = (amount: number, method: string, reference: string) =>
  run(
    () =>
      submit(routes.dashboardSmsBuy, "POST", {
        amount,
        method,
        transaction_ref: reference,
      }),
    "Request sent. Credit is added after we verify the payment.",
  );

export const saveSmsType = (type: SmsType) => run(() => submit(routes.dashboardSmsSettings, "PUT", { type }), "Sender type saved.");

export const saveSmsTemplate = (kind: string, body: string | null) =>
  run(
    () =>
      submit(`${routes.dashboardSmsSettings}/templates/${kind}`, "PUT", {
        body,
      }),
    body === null ? "Template reset to the default." : "Template saved.",
  );

export const saveCustomSmsTemplate = (id: number | null, name: string, body: string) =>
  run(
    () =>
      id === null
        ? submit(`${routes.dashboardSmsSettings}/custom`, "POST", {
            name,
            body,
          })
        : submit(`${routes.dashboardSmsSettings}/custom/${id}`, "PUT", {
            name,
            body,
          }),
    "Template saved.",
  );

export const deleteCustomSmsTemplate = (id: number) => run(() => submit(`${routes.dashboardSmsSettings}/custom/${id}`, "DELETE"), "Template removed.");
