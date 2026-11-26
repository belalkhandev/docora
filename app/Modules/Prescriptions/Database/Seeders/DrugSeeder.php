<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Database\Seeders;

use App\Modules\Prescriptions\Models\Drug;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DrugSeeder extends Seeder
{
    private const array FILES = ['drug_generics', 'drugs', 'complaints', 'diagnoses', 'investigations', 'advices', 'examinations', 'frequencies', 'instructions', 'allergies', 'surgeries', 'lifestyles', 'units', 'observations', 'exam_findings'];

    public function run(): void
    {
        foreach (self::FILES as $file) {
            $handle = fopen(database_path("seeders/sql/{$file}.sql"), 'r');

            while (($line = fgets($handle)) !== false) {
                if (str_starts_with($line, 'REPLACE INTO')) {
                    DB::unprepared($line);
                }
            }

            fclose($handle);
        }

        DB::table('drugs')->whereNull('doctor_id')->update(['is_sanitized' => true]);

        Drug::backfillUuids();
    }
}
