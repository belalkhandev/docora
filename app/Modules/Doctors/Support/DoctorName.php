<?php

namespace App\Modules\Doctors\Support;

use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Str;

final class DoctorName
{
    /**
     * Splits "Dr. Nadia Rahman Karim" into ["Nadia Rahman", "Karim"], dropping a leading title.
     *
     * @return array{0: string, 1: string}
     */
    public static function split(string $name): array
    {
        $name = trim(preg_replace('/^\s*dr\.?\s+/i', '', preg_replace('/\s+/u', ' ', $name)) ?? $name);
        $words = explode(' ', $name);

        if (count($words) === 1) {
            return [$words[0], ''];
        }

        $last = array_pop($words);

        return [implode(' ', $words), $last];
    }

    public static function uniqueSlug(string $firstName, string $lastName): string
    {
        $base = Str::slug("dr {$firstName} {$lastName}") ?: 'doctor';
        $slug = $base;
        $counter = 2;

        while (Doctor::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
