<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Jobs;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Models\Drug;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Writes organization medicine changes into each member doctor's desktop sync log, so devices set up earlier
 * pick them up on their next pull. 'upsert' sends a drug; 'delete' tells the device to hide it from search
 * (it keeps the row so old prescriptions still print).
 */
final class OrgDrugFanout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  'upsert'|'delete'  $operation
     * @param  list<int>|null  $drugIds  null means the whole catalog
     * @param  list<int>|null  $doctorIds  null means every doctor who currently has this catalog on
     */
    public function __construct(
        public int $organizationId,
        public string $operation,
        public ?array $drugIds = null,
        public ?array $doctorIds = null,
    ) {}

    public function handle(OrganizationDirectory $directory): void
    {
        $doctorIds = $this->doctorIds ?? $directory->catalogDoctorIds($this->organizationId);

        if ($doctorIds === []) {
            return;
        }

        Drug::query()
            ->where('organization_id', $this->organizationId)
            ->when($this->drugIds !== null, fn ($query) => $query->whereIn('id', $this->drugIds))
            // A whole-catalog upsert (join, catalog on) only sends what is live; single edits send their own state.
            ->when($this->drugIds === null && $this->operation === 'upsert', fn ($query) => $query->where('is_active', true))
            ->select(['id', 'uuid', 'is_active'])
            ->chunkById(500, function ($drugs) use ($doctorIds): void {
                $now = now();
                $rows = [];

                foreach ($doctorIds as $doctorId) {
                    foreach ($drugs as $drug) {
                        $rows[] = [
                            'doctor_id' => $doctorId,
                            'syncable_type' => SyncType::Drug->value,
                            'syncable_id' => $drug->id,
                            'uuid' => $drug->uuid,
                            'operation' => $this->operation === 'upsert' && $drug->is_active ? 'upsert' : 'delete',
                            'origin_device_id' => null,
                            'created_at' => $now,
                        ];
                    }
                }

                foreach (array_chunk($rows, 1000) as $chunk) {
                    SyncChange::query()->insert($chunk);
                }
            });
    }
}
