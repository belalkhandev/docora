<?php

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Models\SmsPurchase;
use App\Modules\Sms\Support\SmsOwner;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class SmsPurchaseService
{
    public const array METHODS = ['bkash', 'nagad', 'bank'];

    public function __construct(private SmsWalletService $wallets) {}

    public function request(SmsOwner|int $owner, float $amount, string $method, string $reference): SmsPurchase
    {
        return SmsPurchase::query()->create([
            ...SmsOwner::of($owner)->attributes(),
            'amount' => round($amount, 2),
            'method' => $method,
            'transaction_ref' => $reference,
        ]);
    }

    /** Record money a payment gateway has confirmed and add the credit. With a problem to look into, it waits for the team. */
    public function recordOnline(SmsOwner $owner, float $amount, string $reference, ?string $problem): SmsPurchase
    {
        return DB::transaction(function () use ($owner, $amount, $reference, $problem): SmsPurchase {
            $purchase = SmsPurchase::query()->create([
                ...$owner->attributes(),
                'amount' => $amount,
                'method' => 'eps',
                'transaction_ref' => $reference,
                'status' => $problem === null ? 'approved' : 'pending',
                'note' => $problem,
            ]);

            if ($problem === null) {
                $this->credit($purchase);
            }

            return $purchase;
        });
    }

    public function history(SmsOwner|int $owner, int $limit = 30): array
    {
        return SmsPurchase::query()
            ->where(SmsOwner::of($owner)->attributes())
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (SmsPurchase $purchase): array => [
                'id' => $purchase->id,
                'amount' => (float) $purchase->amount,
                'method' => $purchase->method,
                'reference' => $purchase->transaction_ref,
                'status' => $purchase->status ?? 'pending',
                'note' => $purchase->note,
                'createdAt' => $purchase->created_at->toIso8601String(),
            ])
            ->all();
    }

    public function paginate(?string $status, int $page, int $perPage = 30): LengthAwarePaginator
    {
        return SmsPurchase::query()
            ->with(['doctor:id,title,first_name,last_name,phone', 'organization:id,name,phone'])
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function review(int $id, int $adminId, bool $approve, ?string $note): bool
    {
        return DB::transaction(function () use ($id, $adminId, $approve, $note): bool {
            $purchase = SmsPurchase::query()->whereKey($id)->lockForUpdate()->firstOrFail();

            if ($purchase->status !== 'pending') {
                return false;
            }

            $purchase->update([
                'status' => $approve ? 'approved' : 'rejected',
                'note' => $note,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            if ($approve) {
                $this->credit($purchase);
            }

            return true;
        });
    }

    public function adjust(SmsOwner|int $owner, float $amount, string $note): float
    {
        return $this->wallets->credit($owner, round($amount, 2), 'adjustment', ['note' => $note]);
    }

    private function credit(SmsPurchase $purchase): void
    {
        $this->wallets->credit(SmsOwner::fromRow($purchase) ?? throw new LogicException('A purchase always has an owner.'), (float) $purchase->amount, 'purchase', ['sms_purchase_id' => $purchase->id]);
    }
}
