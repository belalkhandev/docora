<?php

namespace App\Modules\Organizations\Data;

use App\Modules\Organizations\Enums\BillItemKind;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class PatientBillInputData extends Data
{
    private const string MOMENT = 'Y-m-d H:i';

    public function __construct(
        public string $request_key,
        public string $patient_name,
        /** @var list<array{kind: string, name: string, quantity: int, unit_price: float|int|string, lab_test_id?: ?int, lab_package_id?: ?int}> */
        public array $items,
        public ?int $appointment_id = null,
        public ?int $doctor_id = null,
        public ?string $patient_phone = null,
        public ?string $patient_age = null,
        public ?string $patient_gender = null,
        public float $discount = 0,
        public ?string $discount_reason = null,
        public float $pay_amount = 0,
        public ?string $pay_method = null,
        public ?string $pay_reference = null,
        public ?string $referred_by = null,
        #[WithCast(DateTimeInterfaceCast::class, format: self::MOMENT)]
        public ?CarbonImmutable $delivery_at = null,
        public ?string $note = null,
    ) {}

    public static function rules(): array
    {
        return [
            'request_key' => ['required', 'uuid'],
            'appointment_id' => ['nullable', 'integer'],
            'doctor_id' => ['nullable', 'integer'],
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_phone' => ['nullable', 'regex:/^\+?[0-9]{10,15}$/'],
            'patient_age' => ['nullable', 'string', 'max:30'],
            'patient_gender' => ['nullable', 'in:male,female,other'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.kind' => ['required', Rule::enum(BillItemKind::class)],
            'items.*.lab_test_id' => ['nullable', 'integer', 'required_if:items.*.kind,lab'],
            'items.*.lab_package_id' => ['nullable', 'integer', 'required_if:items.*.kind,package'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'integer', 'between:1,999'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,1000000'],
            'discount' => ['numeric', 'decimal:0,2', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
            'pay_amount' => ['numeric', 'decimal:0,2', 'min:0'],
            'pay_method' => ['nullable', Rule::enum(PatientPaymentMethod::class)],
            'pay_reference' => ['nullable', 'string', 'max:60'],
            'referred_by' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:255'],
            'delivery_at' => ['nullable', 'date_format:'.self::MOMENT, 'after:now'],
        ];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return ['items.*.name' => 'item name', 'items.*.lab_test_id' => 'lab test', 'items.*.lab_package_id' => 'package', 'delivery_at' => 'report time', 'items.*.quantity' => 'quantity', 'items.*.unit_price' => 'price', 'pay_amount' => 'amount', 'pay_method' => 'payment method'];
    }
}
