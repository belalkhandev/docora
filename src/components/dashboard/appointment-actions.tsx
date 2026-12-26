"use client";

import { useTransition } from "react";
import Link from "next/link";
import { CalendarPlus, Check, CheckCheck, FileText, Pencil, ReceiptText, X } from "lucide-react";
import { updateAppointmentStatus } from "@/actions/appointments";
import { Button, buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { toastAction } from "@/lib/toast";
import type { AppointmentStatus } from "@/types/appointment";

export interface AppointmentActionsProps {
  id: number;
  status: AppointmentStatus;
  patientName: string;
  canPrescribe?: boolean;
  canBook?: boolean;
  canChangeStatus?: boolean;
  canEdit?: boolean;
  onFollowUp?: () => void;
  basePath?: string;
  /** Where to make or open this patient's bill. */
  billHref?: string;
}

export function AppointmentActions({ id, status, patientName, canPrescribe = true, canBook = true, canChangeStatus = true, canEdit = true, onFollowUp, billHref, basePath = routes.dashboardAppointments }: AppointmentActionsProps) {
  const [isPending, startTransition] = useTransition();
  const closed = status === "completed" || status === "cancelled";

  const update = (next: AppointmentStatus) =>
    startTransition(async () => {
      await toastAction(updateAppointmentStatus(id, next, basePath), "Updating appointment…");
    });

  function cancel() {
    if (window.confirm(`Cancel the appointment for ${patientName}?`)) update("cancelled");
  }

  return (
    <div className="flex items-center justify-end gap-1">
      {status === "pending" && canChangeStatus ? (
        <Button size="sm" disabled={isPending} onClick={() => update("confirmed")}>
          <Check className="h-3.5 w-3.5" />
          Confirm
        </Button>
      ) : null}
      {status === "confirmed" && canChangeStatus ? (
        <Button size="sm" disabled={isPending} onClick={() => update("completed")}>
          <CheckCheck className="h-3.5 w-3.5" />
          Complete
        </Button>
      ) : null}
      {status === "cancelled" && canChangeStatus ? (
        <Button
          size="sm"
          variant="secondary"
          disabled={isPending}
          onClick={() => update("pending")}
        >
          Restore
        </Button>
      ) : null}
      {status === "cancelled" || !canPrescribe ? null : (
        <Link
          href={routes.rxWriteFor(id)}
          title="Write prescription"
          aria-label={`Write prescription for ${patientName}`}
          className={buttonStyles({ variant: "ghost", size: "icon" })}
        >
          <FileText className="h-4 w-4" />
        </Link>
      )}
      {billHref ? (
        <Link href={billHref} title="Bill" aria-label={`Bill for ${patientName}`} className={buttonStyles({ variant: "ghost", size: "icon" })}>
          <ReceiptText className="h-4 w-4" />
        </Link>
      ) : null}
      {onFollowUp && canBook && (status === "confirmed" || status === "completed") ? (
        <Button variant="ghost" size="icon" onClick={onFollowUp} title="Book follow-up" aria-label={`Book a follow-up for ${patientName}`}>
          <CalendarPlus className="h-4 w-4" />
        </Button>
      ) : null}
      {canEdit ? (
        <Link href={`${basePath}/${id}/edit`} title="Edit appointment" aria-label={`Edit appointment for ${patientName}`} className={buttonStyles({ variant: "ghost", size: "icon" })}>
          <Pencil className="h-4 w-4" />
        </Link>
      ) : null}
      {closed || !canBook ? null : (
        <Button
          variant="danger"
          size="icon"
          disabled={isPending}
          onClick={cancel}
          title="Cancel appointment"
          aria-label={`Cancel appointment for ${patientName}`}
        >
          <X className="h-4 w-4" />
        </Button>
      )}
    </div>
  );
}
