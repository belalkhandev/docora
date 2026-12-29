"use client";

import { router } from "@inertiajs/react";
import { Search, X } from "lucide-react";
import { useRef, useState } from "react";
import { Button } from "@/components/ui/button";
import { Input, Select } from "@/components/ui/field";
import { queryString } from "@/lib/admin";

interface SelectFilter {
  name: string;
  value: string | null;
  placeholder: string;
  options: { value: string; label: string }[];
  className?: string;
}

interface FilterBarProps {
  path: string;
  search?: { value: string | null; placeholder: string };
  selects?: SelectFilter[];
}

const DEBOUNCE_MS = 300;

export function FilterBar({ path, search, selects = [] }: FilterBarProps) {
  const [term, setTerm] = useState(search?.value ?? "");
  const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
  const active = Boolean(term || selects.some((select) => select.value));

  function visit(nextTerm: string, overrides: Record<string, string> = {}) {
    clearTimeout(timer.current);
    const values: Record<string, string> = { ...Object.fromEntries(selects.map((select) => [select.name, select.value ?? ""])), ...overrides };
    if (search) values.search = nextTerm.trim();
    router.get(`${path}${queryString(values)}`, {}, { replace: true, preserveState: true, preserveScroll: true });
  }

  function handleSearch(value: string) {
    setTerm(value);
    clearTimeout(timer.current);
    timer.current = setTimeout(() => visit(value), DEBOUNCE_MS);
  }

  function reset() {
    setTerm("");
    clearTimeout(timer.current);
    router.get(path, {}, { replace: true, preserveState: true, preserveScroll: true });
  }

  return (
    <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
      {search ? (
        <form
          role="search"
          className="flex w-full gap-2 sm:w-auto"
          onSubmit={(event) => {
            event.preventDefault();
            visit(term);
          }}
        >
          <div className="relative min-w-0 flex-1 sm:w-72 sm:flex-none">
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
              <Search className="h-4 w-4" />
            </span>
            <Input
              type="search"
              value={term}
              onChange={(event) => handleSearch(event.target.value)}
              placeholder={search.placeholder}
              aria-label={search.placeholder}
              className="pl-9"
            />
          </div>
          <Button type="submit">Search</Button>
        </form>
      ) : null}
      {selects.map((select) => (
        <Select
          key={select.name}
          value={select.value ?? ""}
          onChange={(event) => visit(term, { [select.name]: event.target.value })}
          aria-label={select.placeholder}
          className={select.className ?? "sm:w-44"}
        >
          <option value="">{select.placeholder}</option>
          {select.options.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </Select>
      ))}
      {active ? (
        <Button variant="ghost" onClick={reset}>
          <X className="h-4 w-4" />
          Reset
        </Button>
      ) : null}
    </div>
  );
}
