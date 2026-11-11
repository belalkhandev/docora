"use client";

import { Fragment, useSyncExternalStore, type ReactNode } from "react";
import { createPortal } from "react-dom";

export const PANEL_TITLE_SLOT = "panel-title-slot";
export const PANEL_ACTIONS_SLOT = "panel-actions-slot";

interface PageHeaderProps {
  title: string;
  crumbs?: string[];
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

export function PageHeader({ title, crumbs, lead, actions }: PageHeaderProps) {
  const titleSlot = useSlot(PANEL_TITLE_SLOT);
  const actionsSlot = useSlot(PANEL_ACTIONS_SLOT);

  return (
    <>
      {titleSlot
        ? createPortal(
            <h1 className="flex min-w-0 items-center gap-2 truncate font-display text-base font-bold tracking-tight text-slate-900">
              {crumbs && crumbs.length > 1
                ? crumbs.map((crumb, index) => (
                    <Fragment key={crumb}>
                      {index > 0 ? <span aria-hidden className="h-1 w-1 shrink-0 rounded-full bg-slate-300" /> : null}
                      <span className={index === crumbs.length - 1 ? "truncate" : "truncate font-medium text-slate-500"}>
                        {crumb}
                      </span>
                    </Fragment>
                  ))
                : title}
            </h1>,
            titleSlot,
          )
        : null}
      {titleSlot && lead ? createPortal(lead, titleSlot) : null}
      {actionsSlot && actions ? createPortal(actions, actionsSlot) : null}
    </>
  );
}
