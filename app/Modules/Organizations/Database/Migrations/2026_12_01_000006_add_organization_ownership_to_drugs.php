<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Lets an organization own drugs next to global and doctor-custom rows.
 *
 * owner_key is a VIRTUAL generated column: MySQL refuses a STORED one because drugs.doctor_id cascades on delete.
 * It is never NULL, so (brand, form, strength, owner_key) really blocks duplicates, unlike the old index where
 * every global row had doctor_id NULL. Duplicate global rows are merged first or the new index cannot build.
 *
 * A CHECK keeping doctor_id and organization_id apart is not possible for the same cascade reason; DrugCatalog
 * never sets both.
 */
return new class extends Migration
{
    private const array REFERENCES = ['prescription_medicines', 'rx_history_medications'];

    public function up(): void
    {
        Schema::table('drugs', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable()->after('id');
            $table->foreignId('organization_id')->nullable()->after('doctor_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('organization_id');
        });

        $this->backfillUuids();
        $this->mergeDuplicateGlobals();

        Schema::table('drugs', function (Blueprint $table): void {
            $table->string('owner_key', 24)
                ->virtualAs("CASE WHEN organization_id IS NOT NULL THEN CONCAT('o:', organization_id) WHEN doctor_id IS NOT NULL THEN CONCAT('d:', doctor_id) ELSE 'g' END")
                ->after('is_active');
            $table->unique('uuid', 'drugs_uuid_unique');
            $table->index(['organization_id', 'is_active']);
        });

        Schema::table('drugs', function (Blueprint $table): void {
            $table->dropUnique('drugs_owner_unique');
            $table->unique(['brand', 'form', 'strength', 'owner_key'], 'drugs_owner_unique');
        });
    }

    public function down(): void
    {
        Schema::table('drugs', function (Blueprint $table): void {
            $table->dropUnique('drugs_owner_unique');
            $table->unique(['brand', 'form', 'strength', 'doctor_id'], 'drugs_owner_unique');
        });

        Schema::table('drugs', function (Blueprint $table): void {
            $table->dropUnique('drugs_uuid_unique');
            $table->dropColumn('owner_key');
            $table->dropConstrainedForeignId('organization_id');
            $table->dropIndex(['organization_id', 'is_active']);
            $table->dropColumn(['uuid', 'is_active']);
        });
    }

    private function backfillUuids(): void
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

    private function mergeDuplicateGlobals(): void
    {
        $groups = DB::table('drugs')
            ->whereNull('doctor_id')
            ->groupBy('brand', 'form', 'strength')
            ->havingRaw('COUNT(*) > 1')
            ->selectRaw('MIN(id) AS keep, GROUP_CONCAT(id) AS ids')
            ->get();

        foreach ($groups as $group) {
            $drop = array_values(array_diff(array_map('intval', explode(',', (string) $group->ids)), [(int) $group->keep]));

            DB::transaction(function () use ($group, $drop): void {
                foreach (self::REFERENCES as $table) {
                    DB::table($table)->whereIn('drug_id', $drop)->update(['drug_id' => $group->keep]);
                }

                DB::table('drugs')->whereIn('id', $drop)->delete();
            });
        }
    }
};
