<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionMedicine;
use App\Modules\Prescriptions\Repositories\CatalogRepository;
use App\Modules\Prescriptions\Support\Duration;
use App\Modules\Prescriptions\Support\Label;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class DrugService
{
    private const TERM_KINDS = [
        'complaint' => [CatalogKind::Complaint],
        'diagnosis' => [CatalogKind::Diagnosis, CatalogKind::Complaint],
        'investigation' => [CatalogKind::Investigation],
        'advice' => [CatalogKind::Advice],
        'examination' => [CatalogKind::Examination],
        'observation' => [CatalogKind::Observation],
        'instruction' => [CatalogKind::Instruction],
        'dose' => [CatalogKind::Frequency],
    ];

    private const USAGE_PRESCRIPTIONS = 400;

    private const USAGE_TTL_MINUTES = 10;

    public function __construct(private readonly CatalogRepository $catalog) {}

    public function search(?string $term, int $limit = 8, ?int $doctorId = null): array
    {
        $term = trim((string) $term);
        $escaped = addcslashes($term, '%_\\');

        $results = Drug::query()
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

        if ($doctorId === null || $results === []) {
            return $results;
        }

        $usage = $this->usageFor($doctorId);

        return array_map(function (array $drug) use ($usage): array {
            $drug['suggestion'] = $usage[$this->usageKey("{$drug['form']} {$drug['brand']} {$drug['strength']}")] ?? null;

            return $drug;
        }, $results);
    }

    public function terms(string $type, ?string $term, int $doctorId, int $limit = 12): array
    {
        $names = [];

        foreach (self::TERM_KINDS[$type] as $kind) {
            $names = [...$names, ...$this->catalog->search($kind, $doctorId, $term, $limit)];
        }

        return array_slice(array_values(array_unique($names)), 0, $limit);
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

    private function usageFor(int $doctorId): array
    {
        return Cache::remember(
            "prescriptions.drug-usage.{$doctorId}",
            now()->addMinutes(self::USAGE_TTL_MINUTES),
            fn (): array => $this->buildUsage($doctorId),
        );
    }

    private function buildUsage(int $doctorId): array
    {
        $tally = [];
        $position = 0;

        $ids = Prescription::query()
            ->where('doctor_id', $doctorId)
            ->where('status', '!=', RxStatus::Voided->value)
            ->orderByDesc('id')
            ->limit(self::USAGE_PRESCRIPTIONS)
            ->pluck('id');

        PrescriptionMedicine::query()
            ->join('drugs', 'drugs.id', '=', 'prescription_medicines.drug_id')
            ->join('prescription_medicine_dosages as dosages', fn ($join) => $join
                ->on('dosages.prescription_medicine_id', '=', 'prescription_medicines.id')
                ->where('dosages.position', 0))
            ->join('frequencies', 'frequencies.id', '=', 'dosages.frequency_id')
            ->leftJoin('instructions', 'instructions.id', '=', 'dosages.instruction_id')
            ->whereIn('prescription_medicines.prescription_id', $ids)
            ->orderByDesc('prescription_medicines.prescription_id')
            ->orderBy('prescription_medicines.position')
            ->get([
                'drugs.display_name as name',
                'frequencies.en as frequency_en', 'frequencies.bn as frequency_bn',
                'instructions.en as instruction_en', 'instructions.bn as instruction_bn',
                'dosages.duration', 'dosages.duration_type', 'dosages.duration_text',
            ])
            ->each(function (PrescriptionMedicine $medicine) use (&$tally, &$position): void {
                $key = $this->usageKey((string) $medicine->name);

                $combo = [
                    'frequency' => Label::pick($medicine->frequency_en, $medicine->frequency_bn),
                    'instruction' => Label::pick($medicine->instruction_en, $medicine->instruction_bn),
                    'duration' => Duration::fromColumns($medicine->duration, $medicine->duration_type, $medicine->duration_text)->label(),
                ];
                $comboKey = implode("\0", $combo);

                $tally[$key][$comboKey] ??= ['count' => 0, 'position' => $position++, 'combo' => $combo];
                $tally[$key][$comboKey]['count']++;
            });

        return array_map(function (array $combos): array {
            uasort($combos, fn (array $a, array $b): int => [$b['count'], $a['position']] <=> [$a['count'], $b['position']]);

            return array_values($combos)[0]['combo'];
        }, $tally);
    }

    private function usageKey(string $name): string
    {
        return mb_strtolower(trim($name));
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
