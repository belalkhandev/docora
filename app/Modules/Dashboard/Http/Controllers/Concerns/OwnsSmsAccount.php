<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers\Concerns;

use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Sms\Support\SmsOwner;

trait OwnsSmsAccount
{
    protected function owner(): SmsOwner
    {
        $doctorId = app(DoctorScope::class)->doctorId;
        $manager = app(ManagedChambers::class)->managerOf($doctorId);

        abort_if($manager !== null, 403, __('sms::messages.managed_by_organization', ['name' => $manager?->name]));

        return SmsOwner::doctor($doctorId);
    }
}
