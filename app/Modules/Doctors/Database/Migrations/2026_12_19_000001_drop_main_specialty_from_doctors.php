<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('INSERT INTO doctor_specialty (doctor_id, specialty_id, position)
            SELECT doctors.id, doctors.specialty_id, COALESCE((SELECT MAX(held.position) + 1 FROM doctor_specialty AS held WHERE held.doctor_id = doctors.id), 0)
            FROM doctors
            WHERE doctors.specialty_id IS NOT NULL
            AND NOT EXISTS (SELECT 1 FROM doctor_specialty AS existing WHERE existing.doctor_id = doctors.id AND existing.specialty_id = doctors.specialty_id)');

        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropForeign(['specialty_id']);
        });

        $indexes = collect(Schema::getIndexes('doctors'));
        $single = $indexes->first(fn (array $index): bool => $index['columns'] === ['specialty_id']);
        $covered = $indexes->contains(fn (array $index): bool => array_slice($index['columns'], 0, 2) === ['status', 'rating']);

        Schema::table('doctors', function (Blueprint $table) use ($single, $covered): void {
            if (! $covered) {
                $table->index(['status', 'rating']);
            }

            $table->dropIndex(['status', 'specialty_id', 'rating']);

            if ($single !== null) {
                $table->dropIndex($single['name']);
            }
        });

        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn('specialty_id');
        });

        Schema::table('doctor_specialty', function (Blueprint $table): void {
            $table->dropColumn('is_primary');
        });
    }

    public function down(): void
    {
        Schema::table('doctor_specialty', function (Blueprint $table): void {
            $table->boolean('is_primary')->default(false)->after('specialty_id');
        });

        Schema::table('doctors', function (Blueprint $table): void {
            $table->foreignId('specialty_id')->nullable()->after('slug')->constrained()->restrictOnDelete();
            $table->index(['status', 'specialty_id', 'rating']);
        });

        DB::statement('UPDATE doctors SET specialty_id = (
            SELECT held.specialty_id FROM doctor_specialty AS held WHERE held.doctor_id = doctors.id ORDER BY held.position, held.specialty_id LIMIT 1
        )');

        DB::statement('UPDATE doctor_specialty SET is_primary = 1 WHERE EXISTS (
            SELECT 1 FROM doctors WHERE doctors.id = doctor_specialty.doctor_id AND doctors.specialty_id = doctor_specialty.specialty_id
        )');
    }
};
