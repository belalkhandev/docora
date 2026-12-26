<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Desktop\Support\SyncContext;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Prescriptions\Models\Drug;
use Illuminate\Database\Eloquent\Model;

final class SyncRecorder
{
    public function __construct(private readonly SyncContext $context) {}

    public function upserted(Model $model): void
    {
        $this->record($model, 'upsert');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'delete');
    }

    /** Tells devices about medicines: Docora's own go to everyone, a doctor's own to that doctor. */
    public function drug(Drug $drug, string $operation = 'upsert'): void
    {
        if ($drug->organization_id !== null) {
            return;
        }

        $this->write($drug->doctor_id, SyncType::Drug, $drug, $drug->is_active === false ? 'delete' : $operation);
    }

    /** Tells an organization's own devices about a bill. The key of the request that made it names it everywhere. */
    public function bill(PatientBill $bill): void
    {
        $this->change(['organization_id' => $bill->organization_id, 'uuid' => $bill->request_key], SyncType::PatientBill, $bill, 'upsert');
    }

    private function record(Model $model, string $operation): void
    {
        if ($model->doctor_id === null) {
            return;
        }

        $this->write($model->doctor_id, SyncType::forModel($model), $model, $operation);
    }

    private function write(?int $doctorId, SyncType $type, Model $model, string $operation): void
    {
        $this->change(['doctor_id' => $doctorId, 'uuid' => $model->uuid], $type, $model, $operation);
    }

    /** @param  array<string, int|string|null>  $identity */
    private function change(array $identity, SyncType $type, Model $model, string $operation): void
    {
        SyncChange::query()->create([
            ...$identity,
            'syncable_type' => $type->value,
            'syncable_id' => $model->getKey(),
            'operation' => $operation,
            'origin_device_id' => $this->context->deviceId(),
        ]);
    }
}
