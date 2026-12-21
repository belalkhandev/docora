<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Sms\Http\Controllers\SmsSettingsPanelController;
use App\Modules\Sms\Support\SmsOwner;

final class SmsSettingsController extends SmsSettingsPanelController
{
    protected function owner(): SmsOwner
    {
        return SmsOwner::organization(app(OrgScope::class)->organizationId());
    }

    protected function page(): string
    {
        return 'Org/Sms/Settings';
    }
}
