import type { ReactNode } from "react";
import { Plus, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";

interface RepeatableListProps<T> {
  items: T[];
  addLabel: string;
  emptyLabel: string;
  onAdd: () => void;
  onRemove: (index: number) => void;
  renderItem: (item: T, index: number) => ReactNode;
}

export function RepeatableList<T>({
  items,
  addLabel,
  emptyLabel,
  onAdd,
  onRemove,
  renderItem,
}: RepeatableListProps<T>) {
  return (
    <div className="space-y-3">
      {items.length === 0 ? <p className="text-sm text-slate-500">{emptyLabel}</p> : null}
      {items.map((item, index) => (
        <div
          key={index}
          className="flex items-start gap-2 rounded-md border border-slate-200 bg-slate-50/50 p-3 sm:p-4"
        >
          <div className="min-w-0 flex-1">{renderItem(item, index)}</div>
          <Button
            variant="danger"
            size="icon"
            onClick={() => onRemove(index)}
            aria-label="Remove entry"
          >
            <Trash2 className="h-4 w-4" />
          </Button>
        </div>
      ))}
      <Button variant="secondary" size="sm" onClick={onAdd}>
        <Plus className="h-3.5 w-3.5" />
        {addLabel}
      </Button>
    </div>
  );
}
