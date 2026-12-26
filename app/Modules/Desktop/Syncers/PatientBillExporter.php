<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Models\PatientBillItem;
use App\Modules\Organizations\Models\PatientBillPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class PatientBillExporter implements Exporter
{
    /** @return Builder<PatientBill> */
    public function query(int $organizationId): Builder
    {
        return PatientBill::query()->where('organization_id', $organizationId)
            ->with(['items', 'payments.receiver:id,name', 'creator:id,name', 'canceller:id,name', 'appointment:id,uuid']);
    }

    /** @param  PatientBill  $model */
    public function export(Model $model): array
    {
        return [
            'uuid' => $model->request_key,
            'number' => $model->number(),
            ...$model->only(['temporary_number', 'doctor_id', 'doctor_name', 'patient_name', 'patient_phone', 'patient_age', 'patient_gender', 'subtotal', 'discount', 'discount_reason', 'total', 'paid', 'refunded', 'cancel_reason']),
            'appointment_uuid' => $model->appointment?->uuid,
            'items' => $model->items->map(fn (PatientBillItem $item): array => [...$item->only(['id', 'name', 'quantity', 'unit_price', 'amount']), 'kind' => $item->kind->value])->all(),
            'payments' => $model->payments->map(fn (PatientBillPayment $payment): array => [
                ...$payment->only(['id', 'is_refund', 'amount', 'reference', 'note', 'received_by']),
                'method' => $payment->method->value,
                'by' => $payment->receiver?->name,
                'created_at' => $payment->created_at->toIso8601String(),
            ])->all(),
            'created_by' => $model->created_by,
            'made_by' => $model->creator?->name,
            'cancelled_at' => $model->cancelled_at?->toIso8601String(),
            'cancelled_by' => $model->canceller?->name,
            'created_at' => $model->created_at->toIso8601String(),
            'updated_at' => $model->updated_at->toIso8601String(),
        ];
    }

    public function onlineId(Model $model): int
    {
        return (int) $model->getKey();
    }
}
