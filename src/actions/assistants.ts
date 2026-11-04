import { failure } from "@/lib/actions";
import { submit } from "@/lib/api/client";
import { routes } from "@/config/site";
import { snake } from "@/lib/api/client";
import type { ActionResult } from "@/types/api";
import type { AssistantInput } from "@/types/assistant";

export async function addAssistant(input: AssistantInput): Promise<ActionResult> {
  try {
    await submit(routes.dashboardAssistants, "POST", snake(input));
    return { ok: true, message: "Invitation sent to the assistant." };
  } catch (error) {
    return failure(error);
  }
}

export async function removeAssistant(id: number): Promise<ActionResult> {
  try {
    await submit(`${routes.dashboardAssistants}/${id}`, "DELETE");
    return { ok: true, message: "Assistant removed." };
  } catch (error) {
    return failure(error);
  }
}
