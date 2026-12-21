<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Jobs\SendSmsJob;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Support\SmsOwner;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class SmsService
{
    public function __construct(private SmsWalletService $wallets) {}

    public function queue(string $recipient, SmsKind $kind, string $body, ?int $appointmentId = null, SmsOwner|int|null $owner = null): SmsLog
    {
        $attributes = [
            'appointment_id' => $appointmentId,
            'recipient' => $recipient,
            'kind' => $kind->value,
            'body' => $body,
        ];

        if ($owner === null) {
            $log = SmsLog::query()->create($attributes);
            SendSmsJob::dispatch($log->id)->afterCommit();

            return $log;
        }

        $quote = $this->wallets->quote($owner, $body);
        $attributes = [...$attributes, ...SmsOwner::of($owner)->attributes(), 'type' => $quote['type']->value, 'segments' => $quote['segments']];

        $log = $this->wallets->charge($owner, $quote['cost'], fn (bool $paid): SmsLog => SmsLog::query()->create($paid
            ? [...$attributes, 'cost' => $quote['cost']]
            : [...$attributes, 'cost' => 0, 'status' => 'blocked', 'error' => 'insufficient_balance']));

        if ($log->status !== 'blocked') {
            SendSmsJob::dispatch($log->id)->afterCommit();
        }

        return $log;
    }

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

    public function broadcast(SmsOwner|int $owner, array $recipients, string $body, string $doctorName): array
    {
        $messages = array_map(fn (array $recipient): array => [
            'phone' => $recipient['phone'],
            'body' => SmsTemplateService::fill($body, ['patient' => $recipient['name'], 'doctor' => $doctorName]),
        ], $recipients);

        $total = round(array_sum(array_map(fn (array $message): float => $this->wallets->quote($owner, $message['body'])['cost'], $messages)), 2);

        if ($total > $this->wallets->balance($owner)) {
            throw ValidationException::withMessages(['body' => __('sms::messages.insufficient_balance', ['cost' => number_format($total, 2)])]);
        }

        $sent = 0;

        foreach ($messages as $message) {
            $sent += $this->queue($message['phone'], SmsKind::Custom, $message['body'], null, $owner)->status === 'blocked' ? 0 : 1;
        }

        return ['sent' => $sent, 'cost' => $total];
    }

    public function recent(int $page, int $perPage = 30): LengthAwarePaginator
    {
        return SmsLog::query()->with(['doctor:id,title,first_name,last_name', 'organization:id,name'])->orderByDesc('id')->paginate($perPage, ['*'], 'page', $page);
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
