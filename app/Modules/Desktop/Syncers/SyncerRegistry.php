<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;

final class SyncerRegistry
{
    private array $syncers;

    public function __construct()
    {
        $this->syncers = [
            SyncType::Patient->value => new PatientSyncer,
            SyncType::Appointment->value => new AppointmentSyncer,
            SyncType::Prescription->value => new PrescriptionSyncer,
            SyncType::RxTemplate->value => new RxTemplateSyncer,
            SyncType::RxSetting->value => new RxSettingSyncer,
            SyncType::Vital->value => new VitalSyncer,
            SyncType::DosageDefault->value => new DosageDefaultSyncer,
            SyncType::Drug->value => new DrugSyncer,
        ];
    }

    public function for(SyncType $type): Syncer
    {
        return $this->syncers[$type->value];
    }
}
