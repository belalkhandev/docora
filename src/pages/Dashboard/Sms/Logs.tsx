import { Head, router } from "@inertiajs/react";
import { Search } from "lucide-react";
import { useState, type FormEvent } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { SmsMenu } from "@/components/sms/sms-menu";
import { SmsLogList } from "@/components/sms/sms-parts";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Input, Select } from "@/components/ui/field";
import { useSmsPanel } from "@/lib/sms-paths";
import type { SmsLogRow } from "@/types/sms";

interface Props {
  logs: SmsLogRow[];
  meta: { currentPage: number; lastPage: number; total: number };
  filters: { status: string; search: string };
}

export default function SmsLogs({ logs, meta, filters }: Props) {
  const { paths, suffix } = useSmsPanel();
  const [search, setSearch] = useState(filters.search);
  const visit = (query: Record<string, string | number>) =>
    router.get(paths.logs, query, { preserveScroll: true, preserveState: true, replace: true });
  const query = (page: number, status = filters.status) => ({
    ...(status ? { status } : {}),
    ...(search.trim() ? { search: search.trim() } : {}),
    ...(page > 1 ? { page } : {}),
  });

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    visit(query(1));
  }

  return (
    <>
      <Head title={`SMS log · ${suffix}`} />
      <PageHeader title="SMS log" actions={<SmsMenu />} />
      <div className="space-y-4">
        <form onSubmit={submit} className="flex flex-wrap gap-2">
          <div className="relative min-w-56 flex-1">
            <Search className="pointer-events-none absolute left-3 top-3 h-4 w-4 text-slate-400" />
            <Input
              type="search"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              placeholder="Search by mobile number"
              aria-label="Search by mobile number"
              className="pl-9"
            />
          </div>
          <Select value={filters.status} onChange={(event) => visit(query(1, event.target.value))} aria-label="Status" className="w-52">
            <option value="">All statuses</option>
            <option value="sent">Sent</option>
            <option value="queued">Queued</option>
            <option value="failed">Failed</option>
            <option value="blocked">Not sent: low balance</option>
          </Select>
          <Button type="submit">Search</Button>
        </form>

        <Card>
          <SmsLogList logs={logs} empty="No SMS matches these filters." />
        </Card>

        <div className="flex items-center justify-between text-sm text-slate-500">
          <span>
            {meta.total.toLocaleString("en")} SMS · page {meta.currentPage} of {meta.lastPage}
          </span>
          <div className="flex gap-2">
            <Button variant="secondary" size="sm" disabled={meta.currentPage <= 1} onClick={() => visit(query(meta.currentPage - 1))}>
              Previous
            </Button>
            <Button variant="secondary" size="sm" disabled={meta.currentPage >= meta.lastPage} onClick={() => visit(query(meta.currentPage + 1))}>
              Next
            </Button>
          </div>
        </div>
      </div>
    </>
  );
}
