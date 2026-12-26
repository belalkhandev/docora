<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Support\SyncContext;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\OrganizationMember;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Computers that may still hold bills of a day. A computer without internet cannot say so itself, so one that was not
 * heard from since that day counts too.
 */
final readonly class UnsentBills
{
    /** An open computer is heard from every minute. */
    private const int QUIET_MINUTES = 10;

    public function __construct(private SyncContext $context) {}

    /** @return list<array{name: string, used_by: ?string, last_seen_at: ?string, bills: int}> */
    public function of(int $organizationId, string $date, ?int $userId): array
    {
        $dayStart = CarbonImmutable::parse($date)->startOfDay();
        $quietSince = CarbonImmutable::now()->subMinutes(self::QUIET_MINUTES)->min($dayStart->endOfDay());

        return Device::query()->where('organization_id', $organizationId)->whereNull('revoked_at')
            ->when($userId, fn (Builder $query, int $id) => $query->where('user_id', $id))
            ->with('user:id,name')->orderBy('name')->get()
            ->map(fn (Device $device): array => ['device' => $device, 'bills' => (int) ($device->pending[SyncType::PatientBill->value] ?? 0)])
            ->filter(fn (array $row): bool => $row['bills'] > 0 || $this->isSilent($row['device'], $dayStart, $quietSince))
            ->filter(fn (array $row): bool => $this->mayBill($row['device']))
            ->map(fn (array $row): array => [
                'name' => $row['device']->name,
                'used_by' => $row['device']->user?->name,
                'last_seen_at' => $row['device']->last_seen_at?->toIso8601String(),
                'bills' => $row['bills'],
            ])->values()->all();
    }

    /** After the days a computer may work without internet it makes no more bills, so later days miss nothing from it. */
    private function isSilent(Device $device, CarbonImmutable $dayStart, CarbonImmutable $quietSince): bool
    {
        return $device->id !== $this->context->deviceId()
            && $device->last_seen_at !== null
            && $device->last_seen_at->lt($quietSince)
            && $device->last_seen_at->gte($dayStart->subDays(SyncService::OFFLINE_DAYS));
    }

    private function mayBill(Device $device): bool
    {
        $member = OrganizationMember::query()->where('organization_id', $device->organization_id)->where('user_id', $device->user_id)->first();

        return $member !== null && in_array(OrgPermission::BillsManage, $member->effectivePermissions(), true);
    }
}
