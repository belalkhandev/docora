<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Data;

use Spatie\LaravelData\Data;

final class DoctorSettingsData extends Data
{
    public function __construct(
        public bool $accepts_appointments,
    ) {}

    public static function rules(): array
    {
        return [
            'accepts_appointments' => ['required', 'boolean'],
        ];
    }
}
