"use client";

import { useSyncExternalStore, type ReactNode } from "react";
import { createPortal } from "react-dom";

export const PANEL_TITLE_SLOT = "panel-title-slot";
export const PANEL_ACTIONS_SLOT = "panel-actions-slot";

interface PageHeaderProps {
  title: string;
  lead?: ReactNode;
  actions?: ReactNode;
}

const subscribe = () => () => undefined;

function useSlot(id: string) {
  return useSyncExternalStore(
    subscribe,
    () => document.getElementById(id),
    () => null,
  );
}

export function PageHeader({ title, lead, actions }: PageHeaderProps) {
  const titleSlot = useSlot(PANEL_TITLE_SLOT);
  const actionsSlot = useSlot(PANEL_ACTIONS_SLOT);

  return (
    <>
      {titleSlot
        ? createPortal(
            <h1 className="truncate font-display text-base font-bold tracking-tight text-slate-900">
              {title}
            </h1>,
            titleSlot,
          )
        : null}
      {titleSlot && lead ? createPortal(lead, titleSlot) : null}
      {actionsSlot && actions ? createPortal(actions, actionsSlot) : null}
    </>
  );
}
