<?php

namespace App\Modules\Claims\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class ClaimData extends Data
{
    public function __construct(
        public string $name,
        public string $phone,
        public string $code,
        public string $email,
        public string $registration_number,
        public UploadedFile $certificate,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'string', 'max:10'],
            'email' => ['required', 'email', 'max:255'],
            'registration_number' => ['required', 'string', 'max:40'],
            'certificate' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }
}
