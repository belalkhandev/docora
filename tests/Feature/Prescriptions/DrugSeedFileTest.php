<?php

use App\Modules\Prescriptions\Database\Seeders\DrugSeeder;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function drugSeedStatement(int $rows): string
{
    $handle = fopen(database_path('seeders/sql/drugs.sql'), 'r');

    while (($line = fgets($handle)) !== false) {
        if (str_starts_with($line, 'REPLACE INTO `drugs`')) {
            break;
        }
    }

    fclose($handle);

    $parts = explode('),(', $line, $rows + 1);

    return implode('),(', array_slice($parts, 0, $rows)).');';
}

function loadSeedFile(string $table): void
{
    foreach (file(database_path("seeders/sql/{$table}.sql")) as $line) {
        if (str_starts_with($line, 'REPLACE INTO')) {
            DB::unprepared($line);
        }
    }
}

it('has no source column on drugs', function (): void {
    expect(Schema::hasColumn('drugs', 'source'))->toBeFalse()
        ->and(Schema::hasColumns('drugs', ['brand', 'generic', 'form', 'strength', 'company', 'pack', 'price', 'classes']))->toBeTrue();
});

it('lists no source column in the drug seed file', function (): void {
    $handle = fopen(database_path('seeders/sql/drugs.sql'), 'r');
    $headers = 0;

    while (($line = fgets($handle)) !== false) {
        if (str_starts_with($line, 'REPLACE INTO `drugs`')) {
            $headers++;
            expect(strstr($line, ' VALUES ', true))->not->toContain('`source`');
        }
    }

    fclose($handle);

    expect($headers)->toBeGreaterThan(0);
});

it('loads the first lines of the real drug seed file into the new column layout', function (): void {
    DB::unprepared(drugSeedStatement(3));

    $first = Drug::query()->where('brand', 'Atorva')->firstOrFail();

    expect(Drug::query()->count())->toBe(3)
        ->and($first->generic)->toBe('Atorvastatin')
        ->and($first->form)->toBe('Tab.')
        ->and($first->strength)->toBe('20 mg')
        ->and($first->classes)->toBe(['statin'])
        ->and($first->display_name)->toBe('Tab. Atorva 20 mg')
        ->and($first->source())->toBe('global');
});

it('runs the drug seeder end to end', function (): void {
    (new DrugSeeder)->run();

    expect(Drug::query()->count())->toBe(48585)
        ->and(Drug::query()->whereNull('uuid')->count())->toBe(0)
        ->and(Drug::query()->where('brand', 'Napa')->where('strength', '500 mg')->where('form', 'Tablet')->count())->toBe(1)
        ->and(Drug::query()->where('display_name', 'Tab. Napa 500 mg')->exists())->toBeFalse()
        ->and(Drug::query()->where('display_name', 'Tablet Lasix 40 mg')->firstOrFail()->classes)->toContain('sulfonamide', 'diuretic')
        ->and(Drug::query()->whereIn('display_name', RxDefaults::settings()['presets']['medicines'])->count())->toBe(6);
});

it('seeds every advice in English and Bangla', function (): void {
    loadSeedFile('advices');

    expect(DB::table('advices')->count())->toBe(78)
        ->and(DB::table('advices')->where(fn ($query) => $query->whereNull('en')->orWhere('en', '')->orWhereNull('bn')->orWhere('bn', ''))->count())->toBe(0);
});

it('seeds a clinical term once, without a length of time in its name', function (string $table, int $count): void {
    loadSeedFile($table);

    $names = DB::table($table)->pluck('en')->map(fn (string $name): string => mb_strtolower(preg_replace('/[^\pL\pN]+/u', ' ', $name)));

    expect($names)->toHaveCount($count)
        ->and($names->duplicates()->all())->toBe([])
        ->and($names->filter(fn (string $name): bool => (bool) preg_match('/\bfor \d+ (day|week|month|year)/', $name))->all())->toBe([]);
})->with([
    'complaints' => ['complaints', 959],
    'diagnoses' => ['diagnoses', 212],
    'investigations' => ['investigations', 595],
]);
