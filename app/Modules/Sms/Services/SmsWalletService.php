<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Enums\SmsType;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Models\SmsTransaction;
use App\Modules\Sms\Models\SmsWallet;
use App\Modules\Sms\Support\SmsOwner;
use App\Modules\Sms\Support\SmsSegments;
use Illuminate\Support\Facades\DB;

final readonly class SmsWalletService
{
    public function __construct(private SmsRates $rates) {}

    public function wallet(SmsOwner|int $owner): SmsWallet
    {
        return SmsWallet::query()->firstOrCreate(SmsOwner::of($owner)->attributes());
    }

    public function balance(SmsOwner|int $owner): float
    {
        return (float) $this->wallet($owner)->balance;
    }

    public function type(SmsOwner|int $owner): SmsType
    {
        return SmsType::tryFrom((string) $this->wallet($owner)->type) ?? SmsType::NonMasking;
    }

    public function setType(SmsOwner|int $owner, SmsType $type): void
    {
        $this->wallet($owner)->update(['type' => $type->value]);
    }

    public function quote(SmsOwner|int $owner, string $body): array
    {
        $type = $this->type($owner);
        $segments = SmsSegments::count($body);

        return ['type' => $type, 'segments' => $segments, 'cost' => $this->rates->cost($type, $segments)];
    }

    public function charge(SmsOwner|int $owner, float $cost, callable $log): SmsLog
    {
        return DB::transaction(function () use ($owner, $cost, $log): SmsLog {
            $this->wallet($owner);
            $wallet = SmsWallet::query()->where(SmsOwner::of($owner)->attributes())->lockForUpdate()->firstOrFail();
            $balance = (float) $wallet->balance;

            if ($this->paisa($balance) < $this->paisa($cost)) {
                return $log(false);
            }

            $entry = $log(true);
            $after = round($balance - $cost, 2);
            $wallet->update(['balance' => $after]);

            if ($cost > 0) {
                SmsTransaction::query()->create([
                    ...SmsOwner::of($owner)->attributes(),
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
        $owner = SmsOwner::fromRow($log);

        if ($owner === null || (float) $log->cost <= 0 || $log->refunded_at !== null) {
            return;
        }

        DB::transaction(function () use ($log, $owner): void {
            $claimed = SmsLog::query()->whereKey($log->id)->whereNull('refunded_at')->update(['refunded_at' => now()]);

            if ($claimed === 0) {
                return;
            }

            $this->move($owner, (float) $log->cost, 'refund', ['sms_log_id' => $log->id]);
        });
    }

    public function credit(SmsOwner|int $owner, float $amount, string $type, array $extra = []): float
    {
        return DB::transaction(fn (): float => $this->move($owner, $amount, $type, $extra));
    }

    private function move(SmsOwner|int $owner, float $amount, string $type, array $extra): float
    {
        $this->wallet($owner);
        $wallet = SmsWallet::query()->where(SmsOwner::of($owner)->attributes())->lockForUpdate()->firstOrFail();
        $after = max(0, round((float) $wallet->balance + $amount, 2));
        $wallet->update(['balance' => $after]);

        SmsTransaction::query()->create([
            ...SmsOwner::of($owner)->attributes(),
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
