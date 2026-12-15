<?php

declare(strict_types=1);

namespace App\Modules\Assistants\Enums;

enum AssistantPermission: string
{
    case AppointmentsView = 'appointments.view';
    case AppointmentsBook = 'appointments.book';
    case AppointmentsStatus = 'appointments.status';
    case PatientsManage = 'patients.manage';
    case PrescriptionsDraft = 'prescriptions.draft';
    case PrescriptionsView = 'prescriptions.view';
    case StatsView = 'stats.view';

    public const array DOCTOR_ONLY = ['prescriptions.finalize', 'prescriptions.amend', 'prescriptions.void'];

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function defaults(): array
    {
        return [
            self::AppointmentsView->value,
            self::AppointmentsBook->value,
            self::AppointmentsStatus->value,
            self::PatientsManage->value,
        ];
    }

    public static function forDoctor(): array
    {
        return [...self::values(), ...self::DOCTOR_ONLY];
    }

    public static function resolve(?array $keys): array
    {
        if ($keys === null) {
            return self::defaults();
        }

        return array_values(array_intersect(self::values(), $keys));
    }
}
