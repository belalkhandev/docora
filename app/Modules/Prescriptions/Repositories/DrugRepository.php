<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Repositories;

use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Models\Drug;
use Illuminate\Support\Str;

final readonly class DrugRepository
{
    public function __construct(private OrganizationDirectory $organizations) {}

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

    public function findByName(int $doctorId, string $name): ?Drug
    {
        $id = $this->lookup($doctorId, [trim($name)])[$this->key($name)] ?? null;

        return $id === null ? null : Drug::query()->find($id);
    }

    private function lookup(int $doctorId, array $names): array
    {
        // Global first, then organization, then the doctor's custom rows, so free-typed names resolve to a real catalog row.
        return Drug::query()
            ->visibleTo($doctorId, $this->organizations->catalogOrgIdsFor($doctorId))
            ->whereIn('display_name', $names)
            ->orderByRaw('CASE WHEN organization_id IS NULL AND doctor_id IS NULL THEN 0 WHEN organization_id IS NOT NULL THEN 1 ELSE 2 END')
            ->orderBy('id')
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
            'uuid' => (string) Str::uuid(),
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
