<?php

namespace App\Modules\Organizations\Enums;

enum OrgPermission: string
{
    case ProfileEdit = 'profile.edit';
    case StaffManage = 'staff.manage';
    case DoctorsManage = 'doctors.manage';
    case SeatsManage = 'seats.manage';
    case BillingManage = 'billing.manage';
    case MedicinesManage = 'medicines.manage';
    case CatalogManage = 'catalog.manage';
    case AppointmentsView = 'appointments.view';
    case AppointmentsManage = 'appointments.manage';
    case AppointmentsStatus = 'appointments.status';
    case BillsManage = 'bills.manage';
    case BillsAdjust = 'bills.adjust';
    case BillsReport = 'bills.report';
    case LabManage = 'lab.manage';
    case LabVerify = 'lab.verify';
    case LabPrices = 'lab.prices';
    case SmsManage = 'sms.manage';
    case PageEdit = 'page.edit';
    case ReportsView = 'reports.view';

    public function label(): string
    {
        return match ($this) {
            self::ProfileEdit => 'Edit organization settings',
            self::StaffManage => 'Manage staff',
            self::DoctorsManage => 'Add and manage doctors',
            self::SeatsManage => 'Assign seats',
            self::BillingManage => 'Buy seats and see billing',
            self::MedicinesManage => 'Manage medicines',
            self::CatalogManage => 'Manage investigations and other lists',
            self::AppointmentsView => 'See appointments',
            self::AppointmentsManage => 'Take and edit appointments',
            self::AppointmentsStatus => 'Confirm appointments and run the queue',
            self::BillsManage => 'Make patient bills and take payments',
            self::BillsAdjust => 'Give discounts and refunds, cancel bills',
            self::BillsReport => 'See the day closing of all staff',
            self::LabManage => 'Run the lab: samples and reports',
            self::LabVerify => 'Check, release and correct lab reports',
            self::LabPrices => 'Change the lab test list and prices',
            self::SmsManage => 'Manage SMS and its balance',
            self::PageEdit => 'Edit the public page',
            self::ReportsView => 'See reports',
        };
    }

    /** What a permission needs an organization's type to offer, so staff forms list only what applies. */
    public function capability(): ?OrgCapability
    {
        return match ($this) {
            self::SeatsManage, self::BillingManage => OrgCapability::Seats,
            self::MedicinesManage => OrgCapability::Medicines,
            self::CatalogManage => OrgCapability::Terms,
            self::AppointmentsView, self::AppointmentsManage, self::AppointmentsStatus => OrgCapability::Appointments,
            self::BillsManage, self::BillsAdjust, self::BillsReport => OrgCapability::PatientBills,
            self::LabManage, self::LabPrices => OrgCapability::Lab,
            self::LabVerify => OrgCapability::Pathology,
            self::SmsManage => OrgCapability::Sms,
            self::PageEdit => OrgCapability::LandingPage,
            default => null,
        };
    }
}
