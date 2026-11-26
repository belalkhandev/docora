<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Enums;

enum OrgPermission: string
{
    case ProfileEdit = 'profile.edit';
    case StaffManage = 'staff.manage';
    case DoctorsManage = 'doctors.manage';
    case SeatsManage = 'seats.manage';
    case BillingManage = 'billing.manage';
    case MedicinesManage = 'medicines.manage';
    case PageEdit = 'page.edit';
    case ReportsView = 'reports.view';
}
