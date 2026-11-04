"use client";

import { useState, useTransition, type FormEvent } from "react";
import { LoaderCircle, Mail, Phone, Trash2, UserPlus, UsersRound } from "lucide-react";
import { addAssistant, removeAssistant } from "@/actions/assistants";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { toastAction } from "@/lib/toast";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input } from "@/components/ui/field";
import { cn } from "@/lib/utils";
import type { ActionResult } from "@/types/api";
import type { Assistant, AssistantInput } from "@/types/assistant";
import type { Chamber } from "@/types/doctor";

interface AssistantsManagerProps {
  assistants: Assistant[];
  chambers: Pick<Chamber, "id" | "name" | "area">[];
}

const emptyAssistant: AssistantInput = { name: "", email: "", phone: "", chamberIds: [] };

export function AssistantsManager({ assistants, chambers }: AssistantsManagerProps) {
  const [values, setValues] = useState(emptyAssistant);
  const [result, setResult] = useState<ActionResult | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = result && !result.ok ? result.fieldErrors : {};
  const chamberName = (id: number) => chambers.find((chamber) => chamber.id === id)?.name;

  function set<K extends keyof AssistantInput>(key: K, value: AssistantInput[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function toggleChamber(id: number) {
    set(
      "chamberIds",
      values.chamberIds.includes(id)
        ? values.chamberIds.filter((item) => item !== id)
        : [...values.chamberIds, id],
    );
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const response = await toastAction(addAssistant(values), "Sending invitation…");
      setResult(response);
      if (response.ok) setValues(emptyAssistant);
    });
  }

  function handleRemove(assistant: Assistant) {
    if (!window.confirm(`Remove ${assistant.name}? They will lose access immediately.`)) return;
    startTransition(async () => {
      await toastAction(removeAssistant(assistant.id), "Removing assistant…");
    });
  }

  return (
    <div className="grid gap-5 lg:grid-cols-[1fr_22rem] lg:items-start">
      <Card>
        <CardHeader
          title="Your assistants"
          description="Assistants can view and manage appointments for the chambers you assign."
        />
        {assistants.length === 0 ? (
          <div className="flex flex-col items-center px-6 py-14 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
              <UsersRound className="h-6 w-6" />
            </span>
            <p className="mt-4 text-sm text-slate-600">You have not added an assistant yet.</p>
          </div>
        ) : (
          <ul className="divide-y divide-slate-100">
            {assistants.map((assistant) => (
              <li key={assistant.id} className="flex items-start justify-between gap-4 px-5 py-4 sm:px-6">
                <div className="min-w-0">
                  <p className="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-900">
                    {assistant.name}
                    <Badge tone={assistant.status === "active" ? "success" : "warning"}>
                      {assistant.status === "active" ? "Active" : "Invited"}
                    </Badge>
                  </p>
                  <p className="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                    <span className="inline-flex items-center gap-1.5">
                      <Mail className="h-3.5 w-3.5" />
                      {assistant.email}
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                      <Phone className="h-3.5 w-3.5" />
                      {assistant.phone}
                    </span>
                  </p>
                  <p className="mt-2 flex flex-wrap gap-1.5">
                    {assistant.chamberIds.map((id) => (
                      <Badge key={id}>{chamberName(id) ?? "Removed chamber"}</Badge>
                    ))}
                  </p>
                </div>
                <Button
                  variant="danger"
                  size="icon"
                  disabled={isPending}
                  onClick={() => handleRemove(assistant)}
                  aria-label={`Remove ${assistant.name}`}
                >
                  <Trash2 className="h-4 w-4" />
                </Button>
              </li>
            ))}
          </ul>
        )}
      </Card>

      <Card>
        <CardHeader title="Add an assistant" description="They receive an invitation by email." />
        <CardBody>
          <form onSubmit={handleSubmit} noValidate className="space-y-4">
            <Field label="Full name" htmlFor="assistant-name" error={errors.name}>
              <Input
                id="assistant-name"
                value={values.name}
                onChange={(event) => set("name", event.target.value)}
              />
            </Field>
            <Field label="Email" htmlFor="assistant-email" error={errors.email}>
              <Input
                id="assistant-email"
                type="email"
                value={values.email}
                onChange={(event) => set("email", event.target.value)}
              />
            </Field>
            <Field label="Mobile number" htmlFor="assistant-phone" error={errors.phone}>
              <Input
                id="assistant-phone"
                type="tel"
                placeholder="+880 1XXX XXXXXX"
                value={values.phone}
                onChange={(event) => set("phone", event.target.value)}
              />
            </Field>
            <fieldset>
              <legend className="text-sm font-medium text-slate-700">Chamber access</legend>
              {chambers.length === 0 ? (
                <p className="mt-2 text-sm text-slate-500">Add a chamber first to assign access.</p>
              ) : (
                <div className="mt-2 space-y-2">
                  {chambers.map((chamber) => (
                    <label
                      key={chamber.id}
                      className="flex cursor-pointer items-center gap-3 rounded-md border border-slate-200 px-3 py-2.5 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50"
                    >
                      <input
                        type="checkbox"
                        checked={values.chamberIds.includes(chamber.id)}
                        onChange={() => toggleChamber(chamber.id)}
                        className="h-4 w-4 accent-brand-600"
                      />
                      <span className="min-w-0">
                        <span className="block truncate font-medium text-slate-900">
                          {chamber.name}
                        </span>
                        <span className="text-xs text-slate-500">{chamber.area}</span>
                      </span>
                    </label>
                  ))}
                </div>
              )}
              {errors.chamberIds ? (
                <p className="mt-1.5 text-xs text-rose-600">{errors.chamberIds}</p>
              ) : null}
            </fieldset>
            <Button type="submit" disabled={isPending} className="w-full">
              {isPending ? (
                <LoaderCircle className="h-4 w-4 animate-spin" />
              ) : (
                <UserPlus className="h-4 w-4" />
              )}
              Send invitation
            </Button>
            {result ? (
              <p
                role="status"
                className={cn("text-sm", result.ok ? "text-emerald-700" : "text-rose-600")}
              >
                {result.message}
              </p>
            ) : null}
          </form>
        </CardBody>
      </Card>
    </div>
  );
}
