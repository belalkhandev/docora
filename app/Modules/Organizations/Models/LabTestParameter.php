<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Organizations\Enums\LabResultFlag;
use App\Modules\Organizations\Enums\LabResultKind;
use Illuminate\Database\Eloquent\Model;

class LabTestParameter extends Model
{
    public const string NUMBER = '/^([<>]?)\s*(-?\d[\d,]*(?:\.\d+)?)$/';

    protected $guarded = [];

    protected $casts = [
        'kind' => LabResultKind::class,
        'low' => 'float',
        'high' => 'float',
        'female_low' => 'float',
        'female_high' => 'float',
        'choices' => 'array',
    ];

    public function referenceFor(?string $gender): ?string
    {
        if (filled($this->reference)) {
            return $this->reference;
        }

        if ($this->kind !== LabResultKind::Number) {
            return $this->normal_text;
        }

        $male = self::rangeText($this->low, $this->high);
        $female = $this->hasFemaleRange() ? self::rangeText($this->female_low, $this->female_high) : $male;

        return match (true) {
            $gender === 'male' || $male === $female => $male,
            $gender === 'female' => $female,
            default => implode(', ', array_filter([$male === null ? null : "Male {$male}", $female === null ? null : "Female {$female}"])),
        };
    }

    public function flagFor(string $value, ?string $gender, ?string $reference): ?LabResultFlag
    {
        $value = trim($value);
        $isUsual = $reference === $this->referenceFor($gender);

        if ($value === '') {
            return null;
        }

        if ($this->kind !== LabResultKind::Number) {
            $normal = $isUsual ? $this->normal_text : $reference;

            return blank($normal) ? null : (mb_strtolower($value) === mb_strtolower(trim($normal)) ? LabResultFlag::Normal : LabResultFlag::Abnormal);
        }

        [$low, $high] = $isUsual ? $this->limits($gender) : self::limitsIn($reference);

        if (($low === null && $high === null) || preg_match(self::NUMBER, $value, $parts) !== 1) {
            return null;
        }

        $number = self::toNumber($parts[2]);

        return match ($parts[1]) {
            '<' => $this->flagBelow($number, $low, $high),
            '>' => $this->flagAbove($number, $low, $high),
            default => match (true) {
                $low !== null && $number < $low => LabResultFlag::Low,
                $high !== null && $number > $high => LabResultFlag::High,
                default => LabResultFlag::Normal,
            },
        };
    }

    private function flagBelow(float $number, ?float $low, ?float $high): ?LabResultFlag
    {
        return match (true) {
            $low !== null && $low > 0 && $number <= $low => LabResultFlag::Low,
            ($low === null || $low <= 0) && $number <= $high => LabResultFlag::Normal,
            default => null,
        };
    }

    private function flagAbove(float $number, ?float $low, ?float $high): ?LabResultFlag
    {
        return match (true) {
            $high !== null && $number >= $high => LabResultFlag::High,
            $high === null && $number >= $low => LabResultFlag::Normal,
            default => null,
        };
    }

    /** @return array{0: ?float, 1: ?float} */
    private static function limitsIn(?string $reference): array
    {
        $number = '(-?\d[\d,]*(?:\.\d+)?)';

        return match (true) {
            preg_match("/^{$number}\s*(?:-|–|to)\s*{$number}$/u", (string) $reference, $parts) === 1 => [self::toNumber($parts[1]), self::toNumber($parts[2])],
            preg_match("/^<\s*{$number}$/", (string) $reference, $parts) === 1 => [null, self::toNumber($parts[1])],
            preg_match("/^>\s*{$number}$/", (string) $reference, $parts) === 1 => [self::toNumber($parts[1]), null],
            default => [null, null],
        };
    }

    private static function toNumber(string $text): float
    {
        return (float) str_replace(',', '', $text);
    }

    /** @return array{0: ?float, 1: ?float} */
    public function limits(?string $gender): array
    {
        if ($gender === 'male' || ! $this->hasFemaleRange()) {
            return [$this->low, $this->high];
        }

        if ($gender === 'female') {
            return [$this->female_low, $this->female_high];
        }

        return $this->low === $this->female_low && $this->high === $this->female_high ? [$this->low, $this->high] : [null, null];
    }

    private function hasFemaleRange(): bool
    {
        return $this->female_low !== null || $this->female_high !== null;
    }

    private static function rangeText(?float $low, ?float $high): ?string
    {
        $show = fn (float $number): string => rtrim(rtrim(number_format($number, 4), '0'), '.');

        return match (true) {
            $low !== null && $high !== null => "{$show($low)} - {$show($high)}",
            $low !== null => "> {$show($low)}",
            $high !== null => "< {$show($high)}",
            default => null,
        };
    }
}
