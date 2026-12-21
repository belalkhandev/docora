<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Dashboard\Http\Controllers\Concerns\OwnsSmsAccount;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Sms\Http\Controllers\SmsSettingsPanelController;

final class SmsSettingsController extends SmsSettingsPanelController
{
    use OwnsSmsAccount;

    protected function page(): string
    {
        return 'Dashboard/Settings/Sms';
    }

    protected function managedChambers(): array
    {
        return app(ManagedChambers::class)->runForDoctor(app(DoctorScope::class)->doctorId);
    }
}
