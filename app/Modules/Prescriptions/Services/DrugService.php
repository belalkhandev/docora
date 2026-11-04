<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use App\Modules\Prescriptions\Models\RxTerm;
use Illuminate\Support\Collection;

final class DrugService
{
    public function search(?string $term, int $limit = 8): array
    {
        $term = trim((string) $term);
        $escaped = addcslashes($term, '%_\\');

        return Drug::query()
            ->when($term !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('brand', 'like', "{$escaped}%")
                ->orWhere('generic', 'like', "{$escaped}%")
                ->orWhere('brand', 'like', "%{$escaped}%")
                ->orWhere('generic', 'like', "%{$escaped}%"))
                ->orderByRaw('(brand LIKE ?) DESC, (generic LIKE ?) DESC', ["{$escaped}%", "{$escaped}%"]))
            ->orderBy('brand')
            ->limit($limit)
            ->get(['brand', 'generic', 'form', 'strength', 'classes'])
            ->map(fn (Drug $drug): array => $drug->only(['brand', 'generic', 'form', 'strength', 'classes']))
            ->all();
    }

    public function terms(string $type, ?string $term, int $limit = 12): array
    {
        $term = addcslashes(trim((string) $term), '%_\\');
        $types = $type === 'diagnosis' ? ['diagnosis', 'complaint'] : [$type];

        return RxTerm::query()
            ->whereIn('type', $types)
            ->when($term !== '', fn ($query) => $query->where('name', 'like', "%{$term}%")->orderByRaw('(name LIKE ?) DESC', ["{$term}%"]))
            ->orderByRaw('CHAR_LENGTH(name)')
            ->limit($limit)
            ->pluck('name')
            ->all();
    }

    public function generic(string $name): ?array
    {
        $generic = DrugGeneric::query()->where('name', $name)->first();

        return $generic ? ['name' => $generic->name, 'classes' => $generic->classes, 'sections' => $generic->sections] : null;
    }

    public function allergyAlerts(array $medicines, array $allergies): array
    {
        $terms = collect($allergies)
            ->map(fn (array $item): string => mb_strtolower(trim((string) ($item['text'] ?? ''))))
            ->filter()
            ->unique()
            ->values();

        if ($terms->isEmpty() || $medicines === []) {
            return [];
        }

        $catalog = $this->catalogFor($medicines);
        $alerts = [];

        foreach ($terms as $term) {
            foreach ($medicines as $medicine) {
                $label = (string) ($medicine['name'] ?? '') ?: (string) ($medicine['generic'] ?? '');
                $drug = $catalog->first(fn (Drug $item): bool => $this->matches($item, $medicine));
                $classes = $drug instanceof Drug ? ($drug->classes ?? []) : [];
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $medicine['name'] ?? null,
                    $medicine['generic'] ?? null,
                    $drug instanceof Drug ? $drug->generic : null,
                    ...$classes,
                ])));

                if (str_contains($haystack, $term)) {
                    $alerts[] = [
                        'id' => "{$term}:{$label}",
                        'message' => __('prescriptions::messages.allergy_alert', ['allergy' => $term, 'drug' => $label]),
                    ];
                }
            }
        }

        return $alerts;
    }

    private function catalogFor(array $medicines): Collection
    {
        $names = collect($medicines)
            ->flatMap(function (array $medicine): array {
                $name = mb_strtolower(trim((string) ($medicine['name'] ?? '')));

                return [$name, ...preg_split('/[\s,()]+/u', $name, -1, PREG_SPLIT_NO_EMPTY)];
            })
            ->filter(fn (string $token): bool => mb_strlen($token) >= 3)
            ->unique()
            ->values()
            ->all();

        return $names === [] ? new Collection : Drug::query()->whereIn('brand', $names)->get();
    }

    private function matches(Drug $drug, array $medicine): bool
    {
        $name = mb_strtolower(trim((string) ($medicine['name'] ?? '')));

        return $name !== '' && str_contains($name, mb_strtolower($drug->brand));
    }
}
