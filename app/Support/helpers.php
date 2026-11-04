<?php

declare(strict_types=1);

use App\Modules\Locale\Services\LocaleService;

if (! function_exists('locale_route')) {
    function locale_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return app(LocaleService::class)->route($name, $parameters, $absolute);
    }
}

if (! function_exists('ui')) {
    function ui(string $key, array $replace = []): mixed
    {
        $value = trans('ui.'.$key);

        if (! is_string($value)) {
            return $value;
        }

        foreach ($replace as $name => $replacement) {
            $value = str_replace('{'.$name.'}', (string) $replacement, $value);
        }

        return $value;
    }
}

if (! function_exists('ui_label')) {
    function ui_label(string $map, ?string $key): string
    {
        $key ??= '';
        $value = trans("ui.{$map}.{$key}");

        return is_string($value) && $value !== "ui.{$map}.{$key}" ? $value : $key;
    }
}

if (! function_exists('ui_number')) {
    function ui_number(int|float $value, int $decimals = 0): string
    {
        $formatter = new NumberFormatter(app()->getLocale() === 'bn' ? 'bn_BD' : 'en', NumberFormatter::DECIMAL);
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);

        return (string) $formatter->format($value);
    }
}

if (! function_exists('ui_currency')) {
    function ui_currency(int|float $amount, string $currency = 'BDT'): string
    {
        $formatter = new NumberFormatter(app()->getLocale() === 'bn' ? 'bn_BD' : 'en', NumberFormatter::CURRENCY);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 0);

        return (string) $formatter->formatCurrency($amount, $currency);
    }
}

if (! function_exists('ui_time')) {
    function ui_time(string $value): string
    {
        [$hours, $minutes] = array_map('intval', explode(':', $value));
        $formatter = new IntlDateFormatter(app()->getLocale() === 'bn' ? 'bn_BD' : 'en', IntlDateFormatter::NONE, IntlDateFormatter::SHORT, null, null, 'h:mm a');

        return (string) $formatter->format(mktime($hours, $minutes));
    }
}

if (! function_exists('ui_date')) {
    function ui_date(string $value): string
    {
        $formatter = new IntlDateFormatter(app()->getLocale() === 'bn' ? 'bn_BD' : 'en', IntlDateFormatter::MEDIUM, IntlDateFormatter::NONE);

        return (string) $formatter->format(strtotime($value));
    }
}
