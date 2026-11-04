export type AssistantStatus = "active" | "invited";

export interface Assistant {
  id: number;
  name: string;
  email: string;
  phone: string;
  chamberIds: number[];
  status: AssistantStatus;
  createdAt: string;
}

export type AssistantInput = Pick<Assistant, "name" | "email" | "phone" | "chamberIds">;
