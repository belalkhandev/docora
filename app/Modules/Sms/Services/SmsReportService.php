<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Support\SmsOwner;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

final class SmsReportService
{
    public const int MAX_DAYS = 366;

    public const array STATUSES = ['queued', 'sent', 'failed', 'blocked'];

    public function range(?string $mode, ?string $date, ?string $from, ?string $to): array
    {
        $mode = in_array($mode, ['day', 'week', 'month', 'custom'], true) ? $mode : 'week';
        $anchor = $this->parse($date) ?? CarbonImmutable::today();

        if ($mode === 'custom') {
            $start = $this->parse($from) ?? CarbonImmutable::today()->subDays(29);
            $end = $this->parse($to) ?? CarbonImmutable::today();

            if ($end->lessThan($start)) {
                [$start, $end] = [$end, $start];
            }

            if ($start->diffInDays($end) >= self::MAX_DAYS) {
                $end = $start->addDays(self::MAX_DAYS - 1);
            }

            return ['mode' => $mode, 'from' => $start, 'to' => $end, 'previous' => null, 'next' => null];
        }

        [$start, $end, $previous, $next] = match ($mode) {
            'day' => [$anchor, $anchor, $anchor->subDay(), $anchor->addDay()],
            'month' => [$anchor->startOfMonth(), $anchor->endOfMonth()->startOfDay(), $anchor->startOfMonth()->subMonth(), $anchor->startOfMonth()->addMonth()],
            default => [$anchor->startOfWeek(CarbonImmutable::SATURDAY), $anchor->startOfWeek(CarbonImmutable::SATURDAY)->addDays(6), $anchor->subWeek(), $anchor->addWeek()],
        };

        return ['mode' => $mode, 'from' => $start, 'to' => $end, 'previous' => $previous->toDateString(), 'next' => $next->toDateString()];
    }

    public function stats(SmsOwner|int $owner, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = SmsLog::query()
            ->where(SmsOwner::of($owner)->attributes())
            ->where('status', '!=', 'blocked')
            ->whereNull('refunded_at')
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as messages, SUM(segments) as segments, SUM(cost) as cost')
            ->groupBy('day')
            ->get()
            ->keyBy(fn ($row): string => (string) $row->getAttribute('day'));

        $buckets = [];

        for ($day = $from->startOfDay(); $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $row = $rows->get($day->toDateString());
            $buckets[] = [
                'date' => $day->toDateString(),
                'messages' => (int) ($row?->getAttribute('messages') ?? 0),
                'segments' => (int) ($row?->getAttribute('segments') ?? 0),
                'cost' => round((float) ($row?->getAttribute('cost') ?? 0), 2),
            ];
        }

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'messages' => array_sum(array_column($buckets, 'messages')),
            'segments' => array_sum(array_column($buckets, 'segments')),
            'cost' => round(array_sum(array_column($buckets, 'cost')), 2),
            'buckets' => $buckets,
        ];
    }

    public function logs(SmsOwner|int $owner, int $page, ?string $status, ?string $search, int $perPage = 30): LengthAwarePaginator
    {
        $search = trim((string) $search);

        return SmsLog::query()
            ->where(SmsOwner::of($owner)->attributes())
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where('recipient', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page)
            ->through(fn (SmsLog $log): array => $this->row($log));
    }

    public function recent(SmsOwner|int $owner, int $limit = 8): array
    {
        return SmsLog::query()
            ->where(SmsOwner::of($owner)->attributes())
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (SmsLog $log): array => $this->row($log))
            ->all();
    }

    private function row(SmsLog $log): array
    {
        return [
            'id' => $log->id,
            'to' => $log->recipient,
            'kind' => $log->kind,
            'body' => $log->body,
            'type' => $log->type,
            'segments' => (int) $log->segments,
            'cost' => (float) $log->cost,
            'status' => $log->status ?? 'queued',
            'refunded' => $log->refunded_at !== null,
            'sentAt' => $log->created_at->toIso8601String(),
        ];
    }

    private function parse(?string $date): ?CarbonImmutable
    {
        if ($date === null || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return null;
        }

        return rescue(fn (): CarbonImmutable => CarbonImmutable::createFromFormat('!Y-m-d', $date), null, false);
    }
}
