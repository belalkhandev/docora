<?php

namespace App\Modules\Doctors\Data;

use App\Modules\Doctors\Enums\DoctorType;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class RegisterDoctorData extends Data
{
    public const array GENDERS = ['male', 'female', 'other'];

    public const array TITLES = [
        'Dr.', 'Prof. Dr.', 'Assoc. Prof. Dr.', 'Asst. Prof. Dr.',
        'Capt. Dr.', 'Maj. Dr.', 'Lt. Col. Dr.', 'Col. Dr.', 'Brig. Gen. Dr.', 'Maj. Gen. Dr.',
        'Mr.', 'Mrs.', 'Ms.',
    ];

    public function __construct(
        public string $title,
        public string $full_name,
        public string $email,
        public string $phone,
        public string $gender,
        public string $doctor_type,
        public string $registration_number,
        public string $password,
        public ?string $device_name = null,
        public ?UploadedFile $bmdc_certificate = null,
    ) {}

    public static function rules(): array
    {
        return [
            'title' => ['required', Rule::in(self::TITLES)],
            'full_name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'regex:/^\+?[0-9\s\-]{10,18}$/', 'unique:users,phone'],
            'gender' => ['required', 'in:'.implode(',', self::GENDERS)],
            'doctor_type' => ['required', Rule::enum(DoctorType::class)],
            'registration_number' => ['required', 'string', 'max:40', Rule::unique('doctors', 'registration_number')->where(fn (Builder $query) => $query
                ->where(fn (Builder $inner) => $inner->whereNull('imported_at')->orWhereNotNull('claimed_at')))],
            'password' => ['required', 'string', 'min:6', 'max:255', 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'bmdc_certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * Splits "Dr. Nadia Rahman Karim" into ["Nadia Rahman", "Karim"], dropping a leading title.
     *
     * @return array{0: string, 1: string}
     */
    public function nameParts(): array
    {
        $name = trim(preg_replace('/^\s*dr\.?\s+/i', '', preg_replace('/\s+/u', ' ', $this->full_name)) ?? $this->full_name);
        $words = explode(' ', $name);

        if (count($words) === 1) {
            return [$words[0], ''];
        }

        $last = array_pop($words);

        return [implode(' ', $words), $last];
    }
}
