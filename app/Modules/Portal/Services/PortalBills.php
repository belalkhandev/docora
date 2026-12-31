<?php

namespace App\Modules\Portal\Services;

use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Services\PatientBillScreens;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

/** The bills clinics made out to a mobile number, as the patient may see them. */
final class PortalBills
{
    /** Notes staff write for each other. */
    private const array STAFF_ONLY = ['discount_reason', 'cancel_reason', 'cancelled_by', 'appointment_id', 'note'];

    public function __construct(private readonly ClosedAccounts $closed) {}

    /** @return list<array<string, mixed>> */
    public function list(string $phone): array
    {
        return $this->forPhone($phone)->with('organization:id,name')->latest('id')->limit(200)->get()
            ->map(fn (PatientBill $bill): array => [...PatientBillScreens::row($bill), 'place' => $bill->organization->name])
            ->all();
    }

    /** @return array{bill: array<string, mixed>, letterhead: array<string, mixed>} */
    public function receipt(string $phone, int $id): array
    {
        $bill = $this->forPhone($phone)->with([...PatientBillScreens::RELATIONS, 'organization'])->findOrFail($id);
        $shown = Arr::except(PatientBillScreens::bill($bill), self::STAFF_ONLY);

        return [
            'bill' => [...$shown, 'payments' => array_map(fn (array $payment): array => Arr::except($payment, 'note'), $shown['payments'])],
            'letterhead' => $bill->organization->receiptHead(),
        ];
    }

    /** @return Builder<PatientBill> */
    private function forPhone(string $phone): Builder
    {
        return $this->closed->hideOld(PatientBill::query()->whereIn('patient_phone', PhoneNumber::variants($phone)), $phone);
    }
}
