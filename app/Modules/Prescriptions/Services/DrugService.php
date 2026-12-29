<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Enums\AgeBand;
use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use App\Modules\Prescriptions\Repositories\CatalogRepository;
use App\Modules\Prescriptions\Repositories\DrugRepository;
use App\Modules\Prescriptions\Support\DrugKey;
use App\Support\RankedSearch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

    private const array PUBLIC_FIELDS = ['brand', 'generic', 'form', 'strength', 'classes'];

    private const array COLUMNS = ['brand', 'generic', 'form', 'strength', 'classes', 'company', 'display_name', 'doctor_id', 'organization_id'];

    private const int ALTERNATIVES_PER_PAGE = 20;

    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly OrganizationDirectory $organizations,
        private readonly DrugRepository $drugRepository,
        private readonly DosageSuggestionService $dosages,
    ) {}

    public function search(?string $term, int $limit = 8, ?int $doctorId = null, ?int $age = null): array
    {
        $term = trim((string) $term);
        $tokens = $this->tokens($term);
        $phrase = implode(' ', $tokens);

        $organizationIds = $doctorId === null ? [] : $this->organizations->catalogOrgIdsFor($doctorId);

        $query = $doctorId === null
            ? Drug::query()->where('is_active', true)->whereNull('doctor_id')->whereNull('organization_id')
            : Drug::query()->visibleTo($doctorId, $organizationIds);

        if ($tokens !== []) {
            foreach ($tokens as $token) {
                $like = '%'.addcslashes($token, '%_\\').'%';
                $query->where(fn ($inner) => $inner
                    ->where('brand', 'like', $like)
                    ->orWhere('strength', 'like', $like)
                    ->orWhere('generic', 'like', $like)
                    ->orWhere('form', 'like', $like));
            }

            (new RankedSearch($phrase, ['brand', DB::raw("CONCAT(brand, ' ', strength)"), 'generic', 'strength', 'form']))->order($query);

            $prefix = fn (string $value): string => addcslashes($value, '%_\\').'%';
            $first = $tokens[0];
            $score = ["(CONCAT(brand, ' ', strength) LIKE ?) * 1000", '(brand = ?) * 300', '(brand LIKE ?) * 100'];
            $bindings = [$prefix($phrase), $first, $prefix($first)];

            foreach ($tokens as $token) {
                array_push($score, '(strength LIKE ?) * 60', '(brand LIKE ?) * 30', '(generic LIKE ?) * 15', '(form LIKE ?) * 10');
                array_push($bindings, $prefix($token), $prefix($token), $prefix($token), $prefix($token));
            }

            $priorityIds = $this->organizations->priorityCatalogOrgIds($organizationIds);

            // A small lift so a hospital's or clinic's brand comes before an equally good global match, never above a better one.
            if ($priorityIds !== []) {
                $score[] = 'COALESCE(organization_id IN ('.implode(',', array_fill(0, count($priorityIds), '?')).'), 0) * 5';
                array_push($bindings, ...$priorityIds);
            }

            $query->orderByRaw('('.implode(' + ', $score).') DESC', $bindings);
        }

        $names = $this->organizations->names($organizationIds);

        $results = $query
            ->orderBy('brand')
            ->orderByRaw('CHAR_LENGTH(strength)')
            ->limit($limit)
            ->get(self::COLUMNS);

        if ($doctorId === null) {
            return $results->map(fn (Drug $drug): array => $drug->only(self::PUBLIC_FIELDS))->all();
        }

        $rows = $this->present($doctorId, $results, $names, $age);
        $counts = $this->dosages->usedCounts($doctorId);
        $isUsed = fn (Drug $drug): bool => isset($counts[$this->dosages->nameKey($drug->display_name)]);

        $rank = fn (Drug $drug): int => RankedSearch::rank($phrase, [$drug->brand, "{$drug->brand} {$drug->strength}", $drug->generic, $drug->strength, $drug->form]) ?? 2;

        return $results
            ->map(fn (Drug $drug, int $index): array => ['order' => [$rank($drug), $isUsed($drug) ? 0 : 1], 'row' => $rows[$index]])
            ->sortBy('order')
            ->pluck('row')
            ->all();
    }

    public function alternatives(int $doctorId, string $name, ?string $term, int $page, ?int $age): array
    {
        $none = ['items' => [], 'total' => 0, 'has_more' => false];
        $drug = $this->drugRepository->findByName($doctorId, $name);

        if (! $drug instanceof Drug) {
            return $none;
        }

        $key = DrugKey::for($drug);

        if (! DrugKey::isComparable($key)) {
            return $none;
        }

        $organizationIds = $this->organizations->catalogOrgIdsFor($doctorId);
        $counts = $this->dosages->usedCounts($doctorId);
        $rank = fn (Drug $item): ?int => RankedSearch::rank($term, [$item->brand, $item->company, "{$item->brand} {$item->company}"]);
        $brand = fn (Drug $item): string => $this->dosages->nameKey($item->brand);
        $used = fn (Drug $item): int => $counts[$this->dosages->nameKey($item->display_name)] ?? 0;

        $priorityIds = $this->organizations->priorityCatalogOrgIds($organizationIds);
        $hasPriority = fn (Drug $item): bool => in_array((int) $item->organization_id, $priorityIds, true);

        $matches = Drug::query()
            ->visibleTo($doctorId, $organizationIds)
            ->where('generic', $drug->generic)
            ->whereRaw("REPLACE(strength, ' ', '') = ?", [str_replace(' ', '', $drug->strength)])
            ->orderBy('brand')
            ->orderBy('id')
            ->get(self::COLUMNS)
            ->filter(fn (Drug $item): bool => DrugKey::for($item) === $key && $brand($item) !== $brand($drug))
            ->sortBy([
                fn (Drug $a, Drug $b): int => $used($b) <=> $used($a),
                fn (Drug $a, Drug $b): int => $hasPriority($b) <=> $hasPriority($a),
                fn (Drug $a, Drug $b): int => strnatcasecmp($a->brand, $b->brand),
                fn (Drug $a, Drug $b): int => ($b->company !== null) <=> ($a->company !== null),
            ])
            ->unique($brand)
            ->filter(fn (Drug $item): bool => $rank($item) !== null)
            ->sortBy($rank)
            ->values();

        $slice = $matches->forPage($page, self::ALTERNATIVES_PER_PAGE)->values();
        $rows = $this->present($doctorId, $slice, $this->organizations->names($organizationIds), $age);

        return [
            'items' => array_map(fn (array $row, Drug $item): array => [...$row, 'company' => $item->company, 'used' => $used($item)], $rows, $slice->all()),
            'total' => $matches->count(),
            'has_more' => $matches->count() > $page * self::ALTERNATIVES_PER_PAGE,
        ];
    }

    private function present(int $doctorId, Collection $drugs, array $organizationNames, ?int $age): array
    {
        $targets = $drugs->map(fn (Drug $drug): array => ['key' => DrugKey::for($drug), 'name' => $this->dosages->nameKey($drug->display_name)])->values()->all();
        $suggestions = $this->dosages->forTargets($doctorId, $targets, AgeBand::fromYears($age));

        return $drugs->values()->map(fn (Drug $drug, int $index): array => [
            ...$drug->only(self::PUBLIC_FIELDS),
            'source' => $drug->source(),
            'org_name' => $drug->organization_id === null ? null : ($organizationNames[$drug->organization_id] ?? null),
            'comparable' => DrugKey::isComparable($targets[$index]['key']),
            'suggestions' => $suggestions[$index],
            'suggestion' => $suggestions[$index] !== [] && $suggestions[$index][0]['autofill'] ? $suggestions[$index][0]['steps'][0] : null,
        ])->all();
    }

    private function tokens(string $term): array
    {
        $spaced = preg_replace('/(?<=\p{L})(?=\d)|(?<=\d)(?=\p{L})/u', ' ', mb_strtolower($term)) ?? $term;

        return array_slice(preg_split('/[\s,]+/u', trim($spaced), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5);
    }

    public function terms(string $type, ?string $term, int $doctorId, int $limit = 12): array
    {
        $names = [];

        foreach (self::TERM_KINDS[$type] as $kind) {
            $names = [...$names, ...$this->catalog->search($kind, $doctorId, $term, $limit)];
        }

        return collect($names)->unique()->sortBy(fn (string $name): int => RankedSearch::rank($term, [$name]) ?? 2)->take($limit)->values()->all();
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
                $matched = $catalog->filter(fn (Drug $item): bool => $this->matches($item, $medicine));
                $drugs = $matched->take(1)->merge($matched->whereNull('doctor_id'));
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $medicine['name'] ?? null,
                    $medicine['generic'] ?? null,
                    ...$drugs->pluck('generic')->all(),
                    ...$drugs->flatMap(fn (Drug $item): array => $item->classes ?? [])->all(),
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
