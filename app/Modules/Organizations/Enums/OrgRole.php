<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Enums;

enum OrgRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Manager = 'manager';
    case Catalog = 'catalog';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Catalog => 'Catalog editor',
            default => ucfirst($this->value),
        };
    }

    public function can(OrgPermission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /** @return list<OrgPermission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner, self::Admin => OrgPermission::cases(),
            self::Manager => [OrgPermission::DoctorsManage, OrgPermission::SeatsManage, OrgPermission::PageEdit, OrgPermission::ReportsView],
            self::Catalog => [OrgPermission::MedicinesManage, OrgPermission::ReportsView],
            self::Viewer => [OrgPermission::ReportsView],
        };
    }
}
