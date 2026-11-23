<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections\Concerns;

use Carbon\CarbonImmutable;
use Throwable;

trait NormalizesInput
{
    protected function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    protected function integer(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value >= 0 ? (int) $value : null;
    }

    protected function decimal(mixed $value): ?float
    {
        return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
    }

    protected function date(mixed $value): ?string
    {
        try {
            return $this->text($value) === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', (string) $value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    protected function choice(mixed $value, array $allowed): ?string
    {
        return in_array($value, $allowed, true) ? $value : null;
    }

    protected function show(mixed $value): string
    {
        $value = (string) $value;

        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
