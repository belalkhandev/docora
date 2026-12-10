import { MessageSquareText } from "lucide-react";
import { Card, CardHeader } from "@/components/ui/card";
import { formatDay, formatTime, toISODate } from "@/lib/utils";
import type { SmsMessage } from "@/types/sms";

const kindLabel: Record<SmsMessage["kind"], string> = {
  received: "Request received",
  confirmed: "Confirmed",
  rescheduled: "Rescheduled",
  cancelled: "Cancelled",
  reminder: "Appointment reminder",
  prescription: "Prescription ready",
  follow_up: "Follow-up reminder",
};

export function SmsOutbox({ messages }: { messages: SmsMessage[] }) {
  if (messages.length === 0) return null;

  return (
    <Card>
      <CardHeader
        title="Patient SMS"
        description="The latest messages sent to patients about their appointments."
      />
      <ul className="divide-y divide-slate-100">
        {messages.map((message) => {
          const sent = new Date(message.sentAt);

          return (
            <li key={message.id} className="flex items-start gap-3 px-5 py-3.5 sm:px-6">
              <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                <MessageSquareText className="h-4 w-4" />
              </span>
              <div className="min-w-0 flex-1">
                <p className="flex flex-wrap items-center gap-x-2 text-sm font-medium text-slate-900">
                  {message.to}
                  <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                    {kindLabel[message.kind]}
                  </span>
                </p>
                <p className="mt-0.5 text-sm text-slate-600">{message.body}</p>
              </div>
              <span className="shrink-0 text-xs text-slate-400">
                {formatDay(toISODate(sent), { day: "numeric", month: "short" })}{" "}
                {formatTime(`${String(sent.getHours()).padStart(2, "0")}:${String(sent.getMinutes()).padStart(2, "0")}`)}
              </span>
            </li>
          );
        })}
      </ul>
    </Card>
  );
}
