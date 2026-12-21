<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Organizations\Data\MedicineInputData;
use App\Modules\Organizations\Jobs\OrgDrugFanout;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every medicine on Docora, for the system administrator: Docora's own rows and the ones organizations and doctors added.
 */
final class DrugAdminService
{
    public function paginate(?string $search, ?string $status, ?string $owner, int $page, int $perPage = 25): LengthAwarePaginator
    {
        $like = '%'.addcslashes(trim((string) $search), '%_\\').'%';

        return Drug::query()
            ->with(['doctor', 'organization', 'addedByDoctor', 'addedByOrganization'])
            ->when($owner, fn (Builder $query, string $value) => $query->ownedBy($value))
            ->when(filled($search), fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('brand', 'like', $like)->orWhere('generic', 'like', $like)->orWhere('company', 'like', $like)))
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('brand')
            ->orderBy('strength')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function count(): int
    {
        return Drug::query()->ownedBy('everyone')->where('is_active', true)->count();
    }

    public function create(MedicineInputData $data): Drug
    {
        return $this->guardDuplicate(fn (): Drug => Drug::query()->create([...$this->attributes($data), 'is_sanitized' => true, 'is_active' => true]));
    }

    public function update(int $id, MedicineInputData $data): Drug
    {
        $drug = Drug::query()->findOrFail($id);
        $drug->fill($this->attributes($data));

        if ($drug->isDirty(['brand', 'generic', 'form', 'strength']) && $drug->isUsed()) {
            throw ValidationException::withMessages(['brand' => __('prescriptions::catalog.used_medicine_rename')]);
        }

        return $this->guardDuplicate(function () use ($drug): Drug {
            $drug->save();
            $this->tellDevices($drug);

            return $drug;
        });
    }

    /**
     * Opens a doctor's or an organization's medicine to everyone, with any corrections. A medicine already prescribed under
     * another name stays where it is, so old prescriptions print the same, and the corrected one is added next to it.
     */
    public function openToEveryone(int $id, MedicineInputData $data): Drug
    {
        return $this->guardDuplicate(fn (): Drug => DB::transaction(function () use ($id, $data): Drug {
            $drug = Drug::query()->lockForUpdate()->findOrFail($id);

            if ($drug->isForEveryone()) {
                throw ValidationException::withMessages(['brand' => __('prescriptions::catalog.already_open')]);
            }

            $drug->fill([...$this->attributes($data), 'is_active' => true]);

            if ($drug->isDirty(['brand', 'generic', 'form', 'strength']) && $drug->isUsed()) {
                return Drug::query()->create([
                    ...$this->attributes($data),
                    'is_sanitized' => true,
                    'is_active' => true,
                    'added_by_doctor_id' => $drug->doctor_id,
                    'added_by_organization_id' => $drug->organization_id,
                ]);
            }

            $drug->openToEveryone();

            return $drug;
        }));
    }

    public function setActive(int $id, bool $active): void
    {
        $drug = Drug::query()->findOrFail($id);
        $drug->update(['is_active' => $active]);
        $this->tellDevices($drug);
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $drug = Drug::query()->lockForUpdate()->findOrFail($id);

            if ($drug->isUsed()) {
                throw ValidationException::withMessages(['item' => __('prescriptions::catalog.used_medicine_delete')]);
            }

            $this->tellDevices($drug, 'delete');
            $drug->delete();
        });
    }

    /** @param  'upsert'|'delete'  $operation */
    private function tellDevices(Drug $drug, string $operation = 'upsert'): void
    {
        if ($drug->organization_id !== null) {
            OrgDrugFanout::dispatchSync($drug->organization_id, $operation, [$drug->id]);
        }
    }

    private function guardDuplicate(callable $save): Drug
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['brand' => __('prescriptions::catalog.medicine_exists')]);
        }
    }

    /** @return array<string, mixed> */
    private function attributes(MedicineInputData $data): array
    {
        $generic = DrugGeneric::query()->where('name', $data->generic)->firstOrFail();

        return [
            'brand' => trim($data->brand),
            'generic' => $generic->name,
            'classes' => $generic->classes,
            'form' => trim($data->form),
            'strength' => trim((string) $data->strength),
            'pack' => filled($data->pack) ? trim($data->pack) : null,
            'price' => filled($data->price) ? trim($data->price) : null,
            'company' => filled($data->company) ? trim($data->company) : null,
        ];
    }
}
