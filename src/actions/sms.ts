import { failure } from "@/lib/actions";
import { submit } from "@/lib/api/client";
import type { ActionResult } from "@/types/api";
import type { SmsSwitches, SmsType } from "@/types/sms";

async function run(task: () => Promise<void>, message: string): Promise<ActionResult> {
  try {
    await task();
    return { ok: true, message };
  } catch (error) {
    return failure(error);
  }
}

export const sendSms = (path: string, patientIds: number[], numbers: string[], body: string, count: number) =>
  run(
    () =>
      submit(path, "POST", {
        patient_ids: patientIds,
        numbers,
        body,
      }),
    count === 1 ? "SMS queued." : `${count.toLocaleString("en")} SMS queued.`,
  );

export const requestSmsPurchase = (path: string, amount: number, method: string, reference: string) =>
  run(
    () =>
      submit(path, "POST", {
        amount,
        method,
        transaction_ref: reference,
      }),
    "Request sent. Credit is added after we verify the payment.",
  );

export const saveSmsType = (path: string, type: SmsType) => run(() => submit(path, "PUT", { type }), "Sender type saved.");

export const saveSmsSwitches = (path: string, changes: Partial<SmsSwitches>, message: string) =>
  run(() => submit(`${path}/switches`, "PATCH", { ...changes }), message);

export const saveSmsTemplate = (path: string, kind: string, body: string | null) =>
  run(
    () =>
      submit(`${path}/templates/${kind}`, "PUT", {
        body,
      }),
    body === null ? "Template reset to the default." : "Template saved.",
  );

export const saveCustomSmsTemplate = (path: string, id: number | null, name: string, body: string) =>
  run(
    () =>
      id === null
        ? submit(`${path}/custom`, "POST", {
            name,
            body,
          })
        : submit(`${path}/custom/${id}`, "PUT", {
            name,
            body,
          }),
    "Template saved.",
  );

export const deleteCustomSmsTemplate = (path: string, id: number) => run(() => submit(`${path}/custom/${id}`, "DELETE"), "Template removed.");
