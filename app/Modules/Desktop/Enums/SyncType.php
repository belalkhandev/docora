<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Enums;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxSetting;
use App\Modules\Prescriptions\Models\RxTemplate;
use Illuminate\Database\Eloquent\Model;

enum SyncType: string
{
    case Patient = 'patient';
    case Appointment = 'appointment';
    case Prescription = 'prescription';
    case RxTemplate = 'rx_template';
    case RxSetting = 'rx_setting';
    // Server-to-device only: organization medicines reaching member doctors. A delete means hide from search, keep for old prescriptions.
    case Drug = 'drug';

    public function model(): string
    {
        return match ($this) {
            self::Patient => DoctorPatient::class,
            self::Appointment => Appointment::class,
            self::Prescription => Prescription::class,
            self::RxTemplate => RxTemplate::class,
            self::RxSetting => RxSetting::class,
            self::Drug => Drug::class,
        };
    }

    /** Whether devices may push changes of this type. */
    public function pushable(): bool
    {
        return $this !== self::Drug;
    }

    public static function forModel(Model $model): self
    {
        foreach (self::cases() as $type) {
            if ($model instanceof ($type->model())) {
                return $type;
            }
        }

        throw new \InvalidArgumentException('Model is not syncable: '.$model::class);
    }
}
