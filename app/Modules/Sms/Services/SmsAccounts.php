<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\NotificationSettings;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Sms\Support\SmsOwner;
use Illuminate\Support\Facades\DB;

/**
 * Decides who sends and pays for a doctor's patient SMS, and which messages that account has switched on.
 */
final readonly class SmsAccounts
{
    public function __construct(private ManagedChambers $chambers) {}

    public function for(int $doctorId, ?int $chamberId): SmsOwner
    {
        $organization = $chamberId === null ? $this->chambers->managerOf($doctorId) : $this->chambers->organizationFor($chamberId);

        return $organization === null ? SmsOwner::doctor($doctorId) : SmsOwner::organization($organization->id);
    }

    public function settings(SmsOwner $owner): NotificationSettings
    {
        return NotificationSettings::from($owner->isOrganization()
            ? (Organization::query()->find($owner->id, ['id', 'settings'])?->settings['notifications'] ?? null)
            : Doctor::query()->find($owner->id, ['id', 'notification_settings'])?->notification_settings);
    }

    /** @param  array<string, mixed>  $changes */
    public function save(SmsOwner $owner, array $changes): void
    {
        DB::transaction(function () use ($owner, $changes): void {
            if ($owner->isOrganization()) {
                $organization = Organization::query()->lockForUpdate()->findOrFail($owner->id);
                $settings = $organization->settings ?? [];
                $organization->update(['settings' => [...$settings, 'notifications' => NotificationSettings::from([...($settings['notifications'] ?? []), ...$changes])->toArray()]]);

                return;
            }

            $doctor = Doctor::query()->lockForUpdate()->findOrFail($owner->id);
            $doctor->update(['notification_settings' => NotificationSettings::from([...($doctor->notification_settings ?? []), ...$changes])->toArray()]);
        });
    }
}
