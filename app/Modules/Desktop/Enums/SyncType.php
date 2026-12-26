<?php

namespace App\Modules\Desktop\Enums;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\PatientVital;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxDosageDefault;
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
    case Vital = 'vital';
    case DosageDefault = 'dosage_default';
    // Server-to-device only: organization medicines reaching member doctors, and Docora's own. A delete means hide from search, keep for old prescriptions.
    case Drug = 'drug';
    // Belongs to an organization and not to a doctor. Only a clinic's devices know it.
    case PatientBill = 'patient_bill';

    /** Devices from this protocol on know every type. Docora Desktop registers with protocol 1. */
    public const int OFFLINE_PROTOCOL = 2;

    public function model(): string
    {
        return match ($this) {
            self::Patient => DoctorPatient::class,
            self::Appointment => Appointment::class,
            self::Prescription => Prescription::class,
            self::RxTemplate => RxTemplate::class,
            self::RxSetting => RxSetting::class,
            self::Vital => PatientVital::class,
            self::DosageDefault => RxDosageDefault::class,
            self::Drug => Drug::class,
            self::PatientBill => PatientBill::class,
        };
    }

    /** Whether a doctor's devices may push changes of this type. */
    public function pushable(): bool
    {
        return ! in_array($this, [self::Drug, self::PatientBill], true);
    }

    /** @return list<string> types an older device would not understand */
    public static function unknownTo(int $protocol): array
    {
        return $protocol >= self::OFFLINE_PROTOCOL ? [] : [self::Vital->value, self::DosageDefault->value];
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
