<?php

namespace App\Modules\Prescriptions\Models;

use App\Modules\Desktop\Services\SyncRecorder;
use App\Modules\Prescriptions\Concerns\HasCatalogOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Drug extends Model
{
    use HasCatalogOwner;

    protected $guarded = ['owner_key'];

    protected $casts = ['classes' => 'array', 'is_sanitized' => 'boolean', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (Drug $drug): void {
            $drug->uuid ??= (string) Str::uuid();
        });

        static::saved(function (Drug $drug): void {
            if ($drug->wasRecentlyCreated || $drug->wasChanged()) {
                app(SyncRecorder::class)->drug($drug);
            }
        });

        static::deleted(fn (Drug $drug) => app(SyncRecorder::class)->drug($drug, 'delete'));
    }

    /**
     * Global rows, the doctor's own custom rows, and active rows of the organizations whose catalog the doctor has on.
     *
     * @param  list<int>  $organizationIds
     */
    public function scopeVisibleTo(Builder $query, int $doctorId, array $organizationIds = []): Builder
    {
        return $query->where('drugs.is_active', true)->where(fn (Builder $inner) => $inner
            ->where(fn (Builder $own) => $own->whereNull('drugs.doctor_id')->whereNull('drugs.organization_id'))
            ->orWhere('drugs.doctor_id', $doctorId)
            ->when($organizationIds !== [], fn (Builder $orgs) => $orgs->orWhereIn('drugs.organization_id', $organizationIds)));
    }

    public function isCustom(): bool
    {
        return $this->doctor_id !== null;
    }

    /** Whether any prescription points to this row, so its printed name must stay as it is. */
    public function isUsed(): bool
    {
        return DB::table('prescription_medicines')->where('drug_id', $this->id)->exists()
            || DB::table('rx_history_medications')->where('drug_id', $this->id)->exists();
    }

    public function source(): string
    {
        return match (true) {
            $this->organization_id !== null => 'org',
            $this->doctor_id !== null => 'mine',
            default => 'global',
        };
    }

    /** Gives a uuid to rows inserted without one (raw seed files, bulk inserts). */
    public static function backfillUuids(): void
    {
        DB::table('drugs')->whereNull('uuid')->select('id')->chunkById(1000, function ($rows): void {
            $cases = [];
            $bindings = [];

            foreach ($rows as $row) {
                $cases[] = 'WHEN ? THEN ?';
                array_push($bindings, $row->id, (string) Str::uuid());
            }

            $ids = $rows->pluck('id')->all();
            DB::update('UPDATE drugs SET uuid = CASE id '.implode(' ', $cases).' END WHERE id IN ('.implode(',', array_fill(0, count($ids), '?')).')', [...$bindings, ...$ids]);
        });
    }
}
