<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

final class Label
{
    public static function pick(?string $en, ?string $bn, string $locale = 'en'): string
    {
        return (string) ($locale === 'bn' ? ($bn ?? $en) : ($en ?? $bn));
    }
}
