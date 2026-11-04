<?php

declare(strict_types=1);

namespace App\Modules\Sms\Jobs;

use App\Modules\Sms\Contracts\SmsGateway;
use App\Modules\Sms\Models\SmsLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class SendSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $logId) {}

    public function handle(SmsGateway $gateway): void
    {
        $log = SmsLog::query()->findOrFail($this->logId);

        $gateway->send($log->recipient, $log->body);

        $log->update(['status' => 'sent']);
    }

    public function failed(Throwable $exception): void
    {
        SmsLog::query()->whereKey($this->logId)->update(['status' => 'failed', 'error' => $exception->getMessage()]);
    }
}
