import type { ReactNode } from "react";
import { cn } from "@/lib/utils";

export const headCell = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500";
export const cell = "px-5 py-3.5 text-sm text-slate-600";

interface Header {
  label: string;
  align?: "right";
}

interface DataTableProps {
  headers: Header[];
  minWidth?: number;
  empty: string;
  isEmpty: boolean;
  children: ReactNode;
}

export function DataTable({ headers, minWidth = 640, empty, isEmpty, children }: DataTableProps) {
  if (isEmpty) return <p className="px-6 py-14 text-center text-sm text-slate-500">{empty}</p>;

  return (
    <div className="overflow-x-auto">
      <table className="w-full border-collapse" style={{ minWidth }}>
        <thead className="border-b border-slate-100 bg-slate-50/60">
          <tr>
            {headers.map((header) => (
              <th key={header.label} className={cn(headCell, header.align === "right" && "text-right")}>
                {header.label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-slate-100">{children}</tbody>
      </table>
    </div>
  );
}
