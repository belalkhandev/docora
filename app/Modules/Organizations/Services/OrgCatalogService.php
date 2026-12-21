<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Data\MedicineInputData;
use App\Modules\Organizations\Jobs\OrgDrugFanout;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * An organization's own medicines. They live in the drugs table with organization_id set, so prescriptions,
 * printing, interaction checks and desktop sync keep working. One that a doctor has prescribed is switched off, never deleted.
 */
final readonly class OrgCatalogService
{
    public const int IMPORT_MAX_ROWS = 5000;

    private const array IDENTITY = ['brand', 'generic', 'form', 'strength'];

    public function __construct(private OrgActivityLogger $activity) {}

    public function paginate(OrgScope $scope, ?string $search, ?string $status, int $page, int $perPage = 25): LengthAwarePaginator
    {
        return Drug::query()
            ->fromOrganization($scope->organizationId())
            ->when($search, fn ($query, string $term) => $query->where(fn ($inner) => $inner
                ->where('brand', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('generic', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('brand')
            ->orderBy('strength')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function count(int $organizationId): int
    {
        return Drug::query()->where('organization_id', $organizationId)->where('is_active', true)->count();
    }

    public function create(OrgScope $scope, MedicineInputData $data): Drug
    {
        $generic = $this->generic($data->generic);

        if ($this->openedToEveryone($scope)->where($this->identity($data))->exists()) {
            throw ValidationException::withMessages(['brand' => 'You added this medicine before, and it is now available to every doctor on Docora.']);
        }

        try {
            $drug = Drug::query()->create([
                ...$this->identity($data),
                'generic' => $generic->name,
                'classes' => $generic->classes,
                'pack' => $this->blank($data->pack),
                'price' => $this->blank($data->price),
                'company' => $this->blank($data->company) ?? ($scope->organization->type->value === 'pharma' ? $scope->organization->name : null),
                'organization_id' => $scope->organizationId(),
                'is_sanitized' => true,
                'is_active' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['brand' => 'This medicine is already in your list. Reactivate it instead if it is switched off.']);
        }

        $this->activity->log($scope->organizationId(), $scope->userId, 'medicine.added', $drug, ['name' => $drug->display_name]);
        OrgDrugFanout::dispatch($scope->organizationId(), 'upsert', [$drug->id]);

        return $drug;
    }

    public function update(OrgScope $scope, int $id, MedicineInputData $data): Drug
    {
        $drug = $this->owned($scope, $id);
        $generic = $this->generic($data->generic);
        $identity = [...$this->identity($data), 'generic' => $generic->name];
        $changesIdentity = collect(self::IDENTITY)->contains(fn (string $field): bool => (string) $drug->{$field} !== (string) $identity[$field]);

        // Old prescriptions print from this row, so its name cannot change once a doctor has used it.
        if ($changesIdentity && $drug->isUsed()) {
            throw ValidationException::withMessages(['brand' => 'Doctors have already prescribed this medicine, so its name, generic, form and strength are fixed. Add a new medicine instead.']);
        }

        try {
            $drug->update([
                ...$identity,
                'classes' => $generic->classes,
                'pack' => $this->blank($data->pack),
                'price' => $this->blank($data->price),
                'company' => $this->blank($data->company),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['brand' => 'Another medicine in your list already has this name, form and strength.']);
        }

        if ($drug->wasChanged()) {
            $this->activity->log($scope->organizationId(), $scope->userId, 'medicine.updated', $drug, ['fields' => array_keys($drug->getChanges())]);
            OrgDrugFanout::dispatch($scope->organizationId(), 'upsert', [$drug->id]);
        }

        return $drug;
    }

    public function setActive(OrgScope $scope, int $id, bool $active): Drug
    {
        $drug = $this->owned($scope, $id);

        if ($drug->is_active !== $active) {
            $drug->update(['is_active' => $active]);
            $this->activity->log($scope->organizationId(), $scope->userId, $active ? 'medicine.activated' : 'medicine.deactivated', $drug);
            OrgDrugFanout::dispatch($scope->organizationId(), $active ? 'upsert' : 'delete', [$drug->id]);
        }

        return $drug;
    }

    public function delete(OrgScope $scope, int $id): void
    {
        $drug = $this->owned($scope, $id);

        if ($drug->isUsed()) {
            throw ValidationException::withMessages(['item' => __('prescriptions::catalog.used_medicine_delete')]);
        }

        // Devices need the row to be told about it, so they hear first.
        OrgDrugFanout::dispatchSync($scope->organizationId(), 'delete', [$drug->id]);
        $drug->delete();
        $this->activity->log($scope->organizationId(), $scope->userId, 'medicine.deleted', $drug, ['name' => $drug->display_name]);
    }

    /** @return list<string> */
    public function generics(?string $term, int $limit = 15): array
    {
        $term = trim((string) $term);

        return DrugGeneric::query()
            ->when($term !== '', fn ($query) => $query->where('name', 'like', addcslashes($term, '%_\\').'%')->orderByRaw('CHAR_LENGTH(name)'))
            ->orderBy('name')
            ->limit($limit)
            ->pluck('name')
            ->all();
    }

    /** @return list<string> */
    public function forms(): array
    {
        return Cache::remember('b2b.drug-forms', now()->addDay(), fn (): array => Drug::query()
            ->whereNull('doctor_id')->whereNull('organization_id')->where('form', '!=', '')
            ->groupBy('form')->orderByRaw('COUNT(*) DESC')->limit(40)->pluck('form')->all());
    }

    /**
     * Check a CSV without writing anything. Valid rows are kept for 30 minutes under the returned token.
     *
     * @return array{token: string|null, counts: array{new: int, update: int, error: int, duplicate: int}, rows: list<array<string, mixed>>}
     */
    public function preview(OrgScope $scope, string $csv): array
    {
        $lines = $this->parse($csv);
        $header = array_map(fn ($cell): string => Str::snake(trim((string) $cell)), array_shift($lines) ?? []);

        foreach (['brand', 'generic', 'form'] as $required) {
            if (! in_array($required, $header, true)) {
                throw ValidationException::withMessages(['csv' => "The first row must name the columns. Missing: {$required}. Expected: brand, generic, form, strength, pack, price."]);
            }
        }

        if (count($lines) > self::IMPORT_MAX_ROWS) {
            throw ValidationException::withMessages(['csv' => 'Import at most '.self::IMPORT_MAX_ROWS.' medicines at a time.']);
        }

        $generics = DrugGeneric::query()->pluck('name')->mapWithKeys(fn (string $name): array => [mb_strtolower($name) => $name])->all();
        $existing = Drug::query()->where('organization_id', $scope->organizationId())->get(['brand', 'form', 'strength'])
            ->mapWithKeys(fn (Drug $drug): array => [$this->key($drug->brand, $drug->form, $drug->strength) => true])->all();
        $opened = $this->openedToEveryone($scope)->get(['brand', 'form', 'strength'])
            ->mapWithKeys(fn (Drug $drug): array => [$this->key($drug->brand, $drug->form, $drug->strength) => true])->all();

        $counts = ['new' => 0, 'update' => 0, 'error' => 0, 'duplicate' => 0];
        $rows = [];
        $valid = [];
        $seen = [];

        foreach ($lines as $index => $cells) {
            if (array_filter($cells, fn ($cell): bool => trim((string) $cell) !== '') === []) {
                continue;
            }

            $row = [];
            foreach ($header as $position => $column) {
                $row[$column] = trim((string) ($cells[$position] ?? ''));
            }

            $item = [
                'brand' => mb_substr($row['brand'] ?? '', 0, 150),
                'generic' => $generics[mb_strtolower($row['generic'] ?? '')] ?? ($row['generic'] ?? ''),
                'form' => mb_substr($row['form'] ?? '', 0, 80),
                'strength' => mb_substr($row['strength'] ?? '', 0, 80),
                'pack' => mb_substr($row['pack'] ?? '', 0, 40),
                'price' => $row['price'] ?? '',
            ];

            $errors = [];
            if ($item['brand'] === '') {
                $errors[] = 'Brand is empty.';
            }
            if ($item['form'] === '') {
                $errors[] = 'Form is empty.';
            }
            if (! isset($generics[mb_strtolower($item['generic'])])) {
                $errors[] = "Generic \"{$item['generic']}\" is not in Docora's list.";
            }
            if ($item['price'] !== '' && (! is_numeric($item['price']) || (float) $item['price'] < 0)) {
                $errors[] = 'Price must be a number.';
            }

            $key = $this->key($item['brand'], $item['form'], $item['strength']);
            $status = match (true) {
                $errors !== [] => 'error',
                isset($seen[$key]), isset($opened[$key]) => 'duplicate',
                isset($existing[$key]) => 'update',
                default => 'new',
            };

            $counts[$status]++;
            $seen[$key] = true;

            if ($status === 'new' || $status === 'update') {
                $valid[] = $item;
            }

            if (count($rows) < 200 || $status === 'error') {
                $rows[] = ['line' => $index + 2, 'status' => $status, 'errors' => $errors, ...$item];
            }
        }

        $token = null;

        if ($valid !== []) {
            $token = Str::random(32);
            Cache::put($this->importKey($scope->organizationId(), $token), $valid, now()->addMinutes(30));
        }

        return ['token' => $token, 'counts' => $counts, 'rows' => array_slice($rows, 0, 300)];
    }

    /**
     * Write previewed rows. Same brand, form and strength updates the existing row, so importing a file twice adds nothing.
     *
     * @return array{written: int}
     */
    public function import(int $organizationId, ?int $userId, string $token): array
    {
        $rows = Cache::pull($this->importKey($organizationId, $token));

        if (! is_array($rows)) {
            return ['written' => 0];
        }

        $startedAt = now()->subSecond();
        $classes = DrugGeneric::query()->whereIn('name', array_unique(array_column($rows, 'generic')))->pluck('classes', 'name')->all();
        $company = DB::table('organizations')->where('id', $organizationId)->where('type', 'pharma')->value('name');

        foreach (array_chunk($rows, 500) as $chunk) {
            $now = now();

            Drug::query()->upsert(array_map(fn (array $item): array => [
                'uuid' => (string) Str::uuid(),
                'brand' => $item['brand'],
                'generic' => $item['generic'],
                'form' => $item['form'],
                'strength' => $item['strength'],
                'pack' => $item['pack'] !== '' ? $item['pack'] : null,
                'price' => $item['price'] !== '' ? $item['price'] : null,
                'company' => $company,
                'classes' => json_encode($classes[$item['generic']] ?? []),
                'organization_id' => $organizationId,
                'doctor_id' => null,
                'is_sanitized' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk), ['brand', 'form', 'strength', 'owner_key'], ['generic', 'classes', 'pack', 'price', 'is_active', 'updated_at']);
        }

        $ids = Drug::query()->where('organization_id', $organizationId)->where('updated_at', '>=', $startedAt)->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $this->activity->log($organizationId, $userId, 'medicines.imported', null, ['rows' => count($rows)]);

        if ($ids !== []) {
            OrgDrugFanout::dispatch($organizationId, 'upsert', $ids);
        }

        return ['written' => count($rows)];
    }

    /** @return Builder<Drug> */
    private function openedToEveryone(OrgScope $scope): Builder
    {
        return Drug::query()->ownedBy('everyone')->where('added_by_organization_id', $scope->organizationId());
    }

    private function owned(OrgScope $scope, int $id): Drug
    {
        return Drug::query()->where('organization_id', $scope->organizationId())->findOrFail($id);
    }

    private function generic(string $name): DrugGeneric
    {
        return DrugGeneric::query()->where('name', $name)->firstOr(fn () => throw ValidationException::withMessages(['generic' => 'Pick a generic from the list.']));
    }

    /** @return array{brand: string, form: string, strength: string} */
    private function identity(MedicineInputData $data): array
    {
        return ['brand' => trim($data->brand), 'form' => trim($data->form), 'strength' => trim((string) $data->strength)];
    }

    private function blank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** @return list<list<string|null>> */
    private function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];

        return array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), $lines);
    }

    private function key(string $brand, string $form, string $strength): string
    {
        return mb_strtolower(trim($brand)."\0".trim($form)."\0".trim($strength));
    }

    private function importKey(int $organizationId, string $token): string
    {
        return "b2b.import.{$organizationId}.{$token}";
    }
}
