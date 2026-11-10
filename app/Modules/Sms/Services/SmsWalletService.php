<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Enums\SmsType;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Models\SmsTransaction;
use App\Modules\Sms\Models\SmsWallet;
use App\Modules\Sms\Support\SmsSegments;
use Illuminate\Support\Facades\DB;

final readonly class SmsWalletService
{
    public function __construct(private SmsRates $rates) {}

    public function wallet(int $doctorId): SmsWallet
    {
        return SmsWallet::query()->firstOrCreate(['doctor_id' => $doctorId]);
    }

    public function balance(int $doctorId): float
    {
        return (float) $this->wallet($doctorId)->balance;
    }

    public function type(int $doctorId): SmsType
    {
        return SmsType::tryFrom((string) $this->wallet($doctorId)->type) ?? SmsType::NonMasking;
    }

    public function setType(int $doctorId, SmsType $type): void
    {
        $this->wallet($doctorId)->update(['type' => $type->value]);
    }

    public function quote(int $doctorId, string $body): array
    {
        $type = $this->type($doctorId);
        $segments = SmsSegments::count($body);

        return ['type' => $type, 'segments' => $segments, 'cost' => $this->rates->cost($type, $segments)];
    }

    public function charge(int $doctorId, float $cost, callable $log): SmsLog
    {
        return DB::transaction(function () use ($doctorId, $cost, $log): SmsLog {
            $this->wallet($doctorId);
            $wallet = SmsWallet::query()->where('doctor_id', $doctorId)->lockForUpdate()->firstOrFail();
            $balance = (float) $wallet->balance;

            if ($this->paisa($balance) < $this->paisa($cost)) {
                return $log(false);
            }

            $entry = $log(true);
            $after = round($balance - $cost, 2);
            $wallet->update(['balance' => $after]);

            if ($cost > 0) {
                SmsTransaction::query()->create([
                    'doctor_id' => $doctorId,
                    'type' => 'charge',
                    'amount' => -$cost,
                    'balance_after' => $after,
                    'sms_log_id' => $entry->id,
                ]);
            }

            return $entry;
        });
    }

    public function refund(SmsLog $log): void
    {
        if ($log->doctor_id === null || (float) $log->cost <= 0 || $log->refunded_at !== null) {
            return;
        }

        DB::transaction(function () use ($log): void {
            $claimed = SmsLog::query()->whereKey($log->id)->whereNull('refunded_at')->update(['refunded_at' => now()]);

            if ($claimed === 0) {
                return;
            }

            $this->move((int) $log->doctor_id, (float) $log->cost, 'refund', ['sms_log_id' => $log->id]);
        });
    }

    public function credit(int $doctorId, float $amount, string $type, array $extra = []): float
    {
        return DB::transaction(fn (): float => $this->move($doctorId, $amount, $type, $extra));
    }

    private function move(int $doctorId, float $amount, string $type, array $extra): float
    {
        $this->wallet($doctorId);
        $wallet = SmsWallet::query()->where('doctor_id', $doctorId)->lockForUpdate()->firstOrFail();
        $after = max(0, round((float) $wallet->balance + $amount, 2));
        $wallet->update(['balance' => $after]);

        SmsTransaction::query()->create([
            'doctor_id' => $doctorId,
            'type' => $type,
            'amount' => $amount,
            'balance_after' => $after,
            ...$extra,
        ]);

        return $after;
    }

    private function paisa(float $amount): int
    {
        return (int) round($amount * 100);
    }
}
