<?php

namespace App\Modules\Organizations\Enums;

enum OrgRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Manager = 'manager';
    case Reception = 'reception';
    case Lab = 'lab';
    case Catalog = 'catalog';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Reception => 'Front desk',
            self::Lab => 'Lab staff',
            self::Catalog => 'Catalog editor',
            default => ucfirst($this->value),
        };
    }

    public function can(OrgPermission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /** Owners and admins always hold everything; for the other roles a custom list replaces the role's own. */
    public function hasFixedPermissions(): bool
    {
        return $this === self::Owner || $this === self::Admin;
    }

    /**
     * @param  list<string>|null  $custom
     * @return list<OrgPermission>
     */
    public function effectivePermissions(?array $custom): array
    {
        if ($custom === null || $this->hasFixedPermissions()) {
            return $this->permissions();
        }

        return array_values(array_filter(OrgPermission::cases(), fn (OrgPermission $permission): bool => in_array($permission->value, $custom, true)));
    }

    /** @return list<OrgPermission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner, self::Admin => OrgPermission::cases(),
            self::Manager => [OrgPermission::DoctorsManage, OrgPermission::SeatsManage, OrgPermission::AppointmentsView, OrgPermission::AppointmentsManage, OrgPermission::AppointmentsStatus, OrgPermission::BillsManage, OrgPermission::BillsAdjust, OrgPermission::BillsReport, OrgPermission::LabManage, OrgPermission::LabVerify, OrgPermission::LabPrices, OrgPermission::SmsManage, OrgPermission::PageEdit, OrgPermission::ReportsView],
            self::Reception => [OrgPermission::AppointmentsView, OrgPermission::AppointmentsManage, OrgPermission::AppointmentsStatus, OrgPermission::BillsManage, OrgPermission::LabManage],
            self::Lab => [OrgPermission::LabManage],
            self::Catalog => [OrgPermission::MedicinesManage, OrgPermission::CatalogManage, OrgPermission::ReportsView],
            self::Viewer => [OrgPermission::ReportsView],
        };
    }
}
