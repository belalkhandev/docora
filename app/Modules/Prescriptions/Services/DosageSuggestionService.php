<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Prescriptions\Enums\AgeBand;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionMedicine;
use App\Modules\Prescriptions\Models\RxDosageDefault;
use App\Modules\Prescriptions\Repositories\DrugRepository;
use App\Modules\Prescriptions\Support\AgeYears;
use App\Modules\Prescriptions\Support\DrugKey;
use App\Modules\Prescriptions\Support\Duration;
use App\Modules\Prescriptions\Support\Label;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class DosageSuggestionService
{
    private const int LIMIT = 5;

    private const int HISTORY_PRESCRIPTIONS = 400;

    private const int HISTORY_TTL_MINUTES = 10;

    private const array FIELDS = ['frequency', 'instruction', 'duration'];

    public function __construct(private readonly DrugRepository $drugs) {}

    public function forName(int $doctorId, string $name, ?int $age): array
    {
        $target = $this->target($doctorId, $name);

        return $this->forTargets($doctorId, [$target], AgeBand::fromYears($age))[0];
    }

    public function forTargets(int $doctorId, array $targets, AgeBand $band): array
    {
        if ($targets === []) {
            return [];
        }

        $history = $this->history($doctorId);
        $defaults = RxDosageDefault::query()
            ->where('doctor_id', $doctorId)
            ->whereIn('match_key', array_values(array_unique(array_column($targets, 'key'))))
            ->get()
            ->groupBy('match_key');

        return array_map(
            fn (array $target): array => $this->build($target, $band, $history[$target['key']] ?? [], $defaults->get($target['key'], new Collection)),
            $targets,
        );
    }

    public function usedCounts(int $doctorId): array
    {
        $counts = [];

        foreach ($this->history($doctorId) as $bands) {
            foreach ($bands as $names) {
                foreach ($names as $name => $combos) {
                    $counts[$name] = ($counts[$name] ?? 0) + array_sum(array_column($combos, 'count'));
                }
            }
        }

        return $counts;
    }

    public function saveDefault(int $doctorId, string $name, array $steps, ?int $age): RxDosageDefault
    {
        return $this->saveFor($doctorId, $name, $steps, AgeBand::fromYears($age));
    }

    /** One default per medicine and age group. The uuid is only used when there is none yet. */
    public function saveFor(int $doctorId, string $name, array $steps, AgeBand $band, ?string $uuid = null): RxDosageDefault
    {
        $default = RxDosageDefault::query()->firstOrNew(
            ['doctor_id' => $doctorId, 'match_key' => $this->target($doctorId, $name)['key'], 'age_band' => $band->value],
            array_filter(['uuid' => $uuid]),
        );
        $default->fill(['medicine_name' => trim($name), 'steps' => $this->cleanSteps($steps)])->save();

        return $default;
    }

    public function deleteDefault(int $doctorId, int $id): void
    {
        RxDosageDefault::query()->where('doctor_id', $doctorId)->findOrFail($id)->delete();
    }

    public function forget(int $doctorId): void
    {
        Cache::forget($this->cacheKey($doctorId));
    }

    public function nameKey(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    public function cleanSteps(array $steps): array
    {
        $clean = array_map(fn (array $step): array => array_combine(
            self::FIELDS,
            array_map(fn (string $field): string => trim((string) ($step[$field] ?? '')), self::FIELDS),
        ), array_values($steps));

        return array_values(array_filter($clean, fn (array $step): bool => implode('', $step) !== ''));
    }

    private function target(int $doctorId, string $name): array
    {
        $drug = $this->drugs->findByName($doctorId, $name);

        return [
            'key' => $drug instanceof Drug ? DrugKey::for($drug) : DrugKey::forName($name),
            'name' => $this->nameKey($name),
        ];
    }

    private function build(array $target, AgeBand $band, array $history, Collection $defaults): array
    {
        $found = [];

        $push = function (string $source, array $steps, ?int $count = null, ?string $from = null, ?int $defaultId = null) use (&$found): void {
            $steps = $this->cleanSteps($steps);
            $signature = mb_strtolower((string) json_encode($steps, JSON_UNESCAPED_UNICODE));

            if (count($found) < self::LIMIT) {
                $found[$signature] ??= ['source' => $source, 'steps' => $steps, 'count' => $count, 'from' => $from, 'default_id' => $defaultId];
            }
        };

        $default = $defaults->firstWhere('age_band', $band->value);

        if ($default !== null) {
            $push('default', $default->steps, from: $default->medicine_name, defaultId: $default->id);
        }

        $names = $history[$band->value] ?? [];

        foreach ($this->ranked([$names[$target['name']] ?? []]) as $index => $combo) {
            $push($index === 0 ? 'usual' : 'also', $combo['steps'], $combo['count']);
        }

        foreach ($this->ranked(array_values(array_diff_key($names, [$target['name'] => true]))) as $combo) {
            $push('generic', $combo['steps'], $combo['count'], $combo['name']);
        }

        if ($band === AgeBand::Child) {
            $adultDefault = $defaults->firstWhere('age_band', AgeBand::Adult->value);

            if ($adultDefault !== null) {
                $push('adult', $adultDefault->steps, from: $adultDefault->medicine_name);
            }

            foreach ($this->ranked(array_values($history[AgeBand::Adult->value] ?? [])) as $combo) {
                $push('adult', $combo['steps'], $combo['count'], $combo['name']);
            }
        }

        return array_map(
            fn (array $suggestion, int $index): array => [...$suggestion, 'autofill' => $index === 0 && $suggestion['source'] !== 'adult'],
            array_values($found),
            array_keys(array_values($found)),
        );
    }

    private function ranked(array $groups): array
    {
        $combos = array_merge([], ...array_map('array_values', $groups));

        usort($combos, fn (array $a, array $b): int => [$b['count'], $a['position']] <=> [$a['count'], $b['position']]);

        return $combos;
    }

    private function history(int $doctorId): array
    {
        return Cache::remember(
            $this->cacheKey($doctorId),
            now()->addMinutes(self::HISTORY_TTL_MINUTES),
            fn (): array => $this->buildHistory($doctorId),
        );
    }

    private function cacheKey(int $doctorId): string
    {
        return "prescriptions.dosage-history.{$doctorId}";
    }

    private function buildHistory(int $doctorId): array
    {
        $bands = Prescription::query()
            ->where('doctor_id', $doctorId)
            ->where('status', RxStatus::Finalized->value)
            ->orderByDesc('id')
            ->limit(self::HISTORY_PRESCRIPTIONS)
            ->with('patient:id,age,date_of_birth')
            ->get(['id', 'patient_id', 'date'])
            ->mapWithKeys(fn (Prescription $prescription): array => [
                $prescription->id => AgeBand::fromYears($prescription->patient === null ? null : AgeYears::of($prescription->patient, $prescription->date))->value,
            ]);

        $medicines = PrescriptionMedicine::query()
            ->whereIn('prescription_id', $bands->keys())
            ->with(['drug:id,brand,generic,form,strength,display_name', 'dosages.frequency', 'dosages.instruction'])
            ->orderByDesc('prescription_id')
            ->orderBy('position')
            ->get(['id', 'prescription_id', 'drug_id', 'position']);

        $history = [];

        foreach ($medicines as $position => $medicine) {
            $steps = $this->cleanSteps($medicine->dosages->map(fn ($dosage): array => [
                'frequency' => Label::pick($dosage->frequency?->en, $dosage->frequency?->bn),
                'instruction' => Label::pick($dosage->instruction?->en, $dosage->instruction?->bn),
                'duration' => Duration::fromColumns($dosage->duration, $dosage->duration_type, $dosage->duration_text)->label(),
            ])->all());

            if ($steps === []) {
                continue;
            }

            $key = DrugKey::for($medicine->drug);
            $band = $bands[$medicine->getAttribute('prescription_id')];
            $name = $this->nameKey($medicine->drug->display_name);
            $signature = mb_strtolower((string) json_encode($steps, JSON_UNESCAPED_UNICODE));

            $history[$key][$band][$name][$signature] ??= ['steps' => $steps, 'count' => 0, 'position' => $position, 'name' => $medicine->drug->display_name];
            $history[$key][$band][$name][$signature]['count']++;
        }

        return $history;
    }
}
