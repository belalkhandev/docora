<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Repositories;

use App\Modules\Prescriptions\Models\Drug;

final class DrugRepository
{
    public function resolve(int $doctorId, array $medicines): array
    {
        $names = array_values(array_unique(array_map(fn (array $medicine): string => $this->displayName($medicine), $medicines)));
        $found = $this->lookup($doctorId, $names);
        $missing = array_filter($medicines, fn (array $medicine): bool => ! isset($found[$this->key($this->displayName($medicine))]));

        if ($missing === []) {
            return $found;
        }

        $now = now();

        Drug::query()->insertOrIgnore(array_map(fn (array $medicine): array => $this->custom($doctorId, $medicine, $now), array_values($missing)));

        return $this->lookup($doctorId, $names);
    }

    private function lookup(int $doctorId, array $names): array
    {
        return Drug::query()
            ->visibleTo($doctorId)
            ->whereIn('display_name', $names)
            ->orderByRaw('doctor_id IS NULL DESC')
            ->get(['id', 'display_name'])
            ->reduce(function (array $map, Drug $drug): array {
                $map[$this->key($drug->display_name)] ??= $drug->id;

                return $map;
            }, []);
    }

    private function custom(int $doctorId, array $medicine, mixed $now): array
    {
        $name = $this->displayName($medicine);
        $form = trim((string) ($medicine['form'] ?? ''));
        $prefixed = $form !== '' && str_starts_with(mb_strtolower($name), mb_strtolower($form.' '));

        return [
            'brand' => mb_substr($prefixed ? trim(mb_substr($name, mb_strlen($form))) : $name, 0, 150),
            'generic' => mb_substr(trim((string) ($medicine['generic'] ?? '')), 0, 255),
            'form' => $prefixed ? mb_substr($form, 0, 80) : '',
            'strength' => '',
            'classes' => '[]',
            'source' => 'doctor',
            'doctor_id' => $doctorId,
            'is_sanitized' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function displayName(array $medicine): string
    {
        return mb_substr(trim((string) ($medicine['name'] ?? '')), 0, 300);
    }

    private function key(string $name): string
    {
        return mb_strtolower(trim($name));
    }
}
