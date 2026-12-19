<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Mews\Purifier\Facades\Purifier;

final class RichText
{
    public static function html(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $html = self::isHtml($value)
            ? trim((string) Purifier::clean($value))
            : self::paragraphs($value);

        return self::plain($html) === null ? null : $html;
    }

    public static function plain(?string $value): ?string
    {
        $value = trim((string) $value);

        if (! self::isHtml($value)) {
            return $value === '' ? null : $value;
        }

        $text = preg_replace(['/<br\s*\/?>\n?/i', '/<\/(p|h[2-4]|li|blockquote)>/i'], "\n", $value);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s*\n\s*/u', "\n", $text));

        return $text === '' ? null : $text;
    }

    public static function max(int $length): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($length): void {
            if (is_string($value) && mb_strlen((string) self::plain($value)) > $length) {
                $fail('validation.max.string')->translate(['max' => (string) $length]);
            }
        };
    }

    private static function isHtml(string $value): bool
    {
        return preg_match('/^<(p|h[2-4]|ul|ol|blockquote|hr)\b/i', $value) === 1;
    }

    private static function paragraphs(string $text): string
    {
        return collect(preg_split('/\R\s*\R/u', $text) ?: [])
            ->map(fn (string $paragraph): string => '<p>'.preg_replace('/\R/u', '<br />', e(trim($paragraph))).'</p>')
            ->implode('');
    }
}
