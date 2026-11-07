<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Jobs\SendSmsJob;
use App\Modules\Sms\Models\SmsLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

final class SmsService
{
    public function queue(string $recipient, SmsKind $kind, string $body, ?int $appointmentId = null): SmsLog
    {
        $log = SmsLog::query()->create([
            'appointment_id' => $appointmentId,
            'recipient' => $recipient,
            'kind' => $kind->value,
            'body' => $body,
        ]);

        SendSmsJob::dispatch($log->id)->afterCommit();

        return $log;
    }

    /**
     * Deliver immediately instead of through the queue, for time-critical messages such as verification codes.
     */
    public function sendNow(string $recipient, SmsKind $kind, string $body): SmsLog
    {
        $log = SmsLog::query()->create(['recipient' => $recipient, 'kind' => $kind->value, 'body' => $body]);

        try {
            SendSmsJob::dispatchSync($log->id);
        } catch (Throwable $exception) {
            $log->update(['status' => 'failed', 'error' => $exception->getMessage()]);

            throw $exception;
        }

        return $log;
    }

    public function recent(int $page, int $perPage = 30): LengthAwarePaginator
    {
        return SmsLog::query()->orderByDesc('id')->paginate($perPage, ['*'], 'page', $page);
    }

    public function recentFor(DoctorScope $scope, int $limit = 6): array
    {
        return SmsLog::query()
            ->whereIn('appointment_id', ScopedAppointments::for($scope)->select('appointments.id'))
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'recipient', 'kind', 'body', 'appointment_id', 'created_at'])
            ->map(fn (SmsLog $log) => [
                'id' => $log->id,
                'to' => $log->recipient,
                'body' => $log->body,
                'kind' => $log->kind,
                'appointmentId' => $log->appointment_id,
                'sentAt' => $log->created_at->toIso8601String(),
            ])
            ->all();
    }
}
