<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Support\AgeLabel;
use App\Modules\Sms\Support\SmsNumbers;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class PatientInputData extends Data
{
    public function __construct(
        public string $name,
        public string $gender,
        public ?string $phone = null,
        public ?string $age = null,
        public ?string $weight = null,
        public ?string $blood_group = null,
        public ?string $date_of_birth = null,
        public ?string $height = null,
        public ?array $allergies = null,
        public ?array $conditions = null,
        public ?string $email = null,
        public ?string $city = null,
        public ?string $address = null,
        public ?string $guardian_name = null,
        public ?string $guardian_phone = null,
        public ?string $notes = null,
    ) {}

    public function shared(): array
    {
        return [
            'phone' => $this->phone ? SmsNumbers::normalize($this->phone) ?? (preg_replace('/\D/', '', $this->phone) ?: null) : null,
            'age' => $this->date_of_birth ? AgeLabel::from(CarbonImmutable::parse($this->date_of_birth)) : $this->age,
            'gender' => $this->gender,
            'blood_group' => $this->blood_group,
            'date_of_birth' => $this->date_of_birth,
        ];
    }

    public function personal(): array
    {
        return [
            'weight' => $this->weight,
            'height' => $this->height,
            'allergies' => $this->list($this->allergies),
            'conditions' => $this->list($this->conditions),
            'email' => $this->email,
            'city' => $this->city,
            'address' => $this->address,
            'guardian_name' => $this->guardian_name,
            'guardian_phone' => $this->guardian_phone ? preg_replace('/\D/', '', $this->guardian_phone) : null,
            'notes' => $this->notes,
        ];
    }

    private function list(?array $items): ?array
    {
        $clean = array_values(array_unique(array_filter(array_map(fn ($item): string => trim((string) $item), $items ?? []))));

        return $clean === [] ? null : $clean;
    }

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['required', 'in:female,male,other'],
            'phone' => ['nullable', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'age' => ['nullable', 'string', 'max:30'],
            'weight' => ['nullable', 'string', 'max:10'],
            'blood_group' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'height' => ['nullable', 'numeric', 'between:30,272'],
            'allergies' => ['nullable', 'array', 'max:30'],
            'allergies.*' => ['nullable', 'string', 'max:100'],
            'conditions' => ['nullable', 'array', 'max:30'],
            'conditions.*' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_phone' => ['nullable', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
