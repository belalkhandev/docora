<?php

declare(strict_types=1);

use App\Modules\Prescriptions\Database\Seeders\DrugSeeder;
use App\Modules\Prescriptions\Models\Drug;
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

    $first = Drug::query()->where('brand', 'Angilock')->firstOrFail();

    expect(Drug::query()->count())->toBe(3)
        ->and($first->generic)->toBe('Losartan')
        ->and($first->form)->toBe('Tab.')
        ->and($first->strength)->toBe('50 mg')
        ->and($first->classes)->toBe(['arb'])
        ->and($first->display_name)->toBe('Tab. Angilock 50 mg')
        ->and($first->source())->toBe('global');
});

it('runs the drug seeder end to end', function (): void {
    (new DrugSeeder)->run();

    expect(Drug::query()->count())->toBe(59579)
        ->and(Drug::query()->whereNull('uuid')->count())->toBe(0)
        ->and(Drug::query()->where('brand', 'Napa')->where('strength', '500 mg')->where('form', 'Tablet')->count())->toBe(1)
        ->and(Drug::query()->where('display_name', 'Tab. Napa 500 mg')->exists())->toBeFalse()
        ->and(Drug::query()->where('display_name', 'Tablet Lasix 40 mg')->firstOrFail()->classes)->toContain('sulfonamide', 'diuretic');
});
