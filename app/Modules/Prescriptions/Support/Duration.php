<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

use App\Modules\Prescriptions\Enums\DurationType;

final readonly class Duration
{
    private const array DIGITS = ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'];

    private const array UNITS = [
        'd' => DurationType::Day, 'day' => DurationType::Day, 'days' => DurationType::Day, 'দিন' => DurationType::Day,
        'w' => DurationType::Week, 'week' => DurationType::Week, 'weeks' => DurationType::Week, 'সপ্তাহ' => DurationType::Week,
        'm' => DurationType::Month, 'month' => DurationType::Month, 'months' => DurationType::Month, 'মাস' => DurationType::Month,
        'y' => DurationType::Year, 'year' => DurationType::Year, 'years' => DurationType::Year, 'বছর' => DurationType::Year,
    ];

    private const array BANGLA_UNITS = ['day' => 'দিন', 'week' => 'সপ্তাহ', 'month' => 'মাস', 'year' => 'বছর', 'once' => 'একবার', 'continue' => 'চলবে'];

    public function __construct(
        public ?int $value = null,
        public ?DurationType $type = null,
        public ?string $text = null,
    ) {}

    public static function parse(string $raw): self
    {
        $raw = trim($raw);

        if ($raw === '') {
            return new self;
        }

        $ascii = mb_strtolower(strtr($raw, self::DIGITS));

        if (preg_match('/^(\d{1,4})\s*([a-z\x{0980}-\x{09FF}]+)\.?$/u', $ascii, $match) === 1 && isset(self::UNITS[$match[2]])) {
            return new self((int) $match[1], self::UNITS[$match[2]]);
        }

        return match (true) {
            in_array($ascii, ['once', 'single dose', 'একবার'], true) => new self(null, DurationType::Once),
            in_array($ascii, ['continue', 'continued', 'ongoing', 'lifelong', 'চলবে', 'চলমান'], true) => new self(null, DurationType::Continue),
            default => new self(null, DurationType::Custom, mb_substr($raw, 0, 60)),
        };
    }

    public static function fromColumns(?int $value, ?string $type, ?string $text): self
    {
        return new self($value, $type === null ? null : DurationType::from($type), $text);
    }

    public function columns(): array
    {
        return ['duration' => $this->value, 'duration_type' => $this->type?->value, 'duration_text' => $this->text];
    }

    public function label(string $locale = 'en'): string
    {
        $bangla = $locale === 'bn';

        return match (true) {
            $this->type === null => '',
            $this->type === DurationType::Custom => (string) $this->text,
            $this->type->isCounted() => $bangla
                ? ui_number((int) $this->value).' '.self::BANGLA_UNITS[$this->type->value]
                : "{$this->value} {$this->type->value}".($this->value > 1 ? 's' : ''),
            default => $bangla ? self::BANGLA_UNITS[$this->type->value] : ucfirst($this->type->value),
        };
    }
}
