<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Symfony\Component\Console\Output\NullOutput;

final class ImportedDoctorsSeeder extends Seeder
{
    public function run(): void
    {
        $file = storage_path('app/private/imports/doctors.json');

        if (! is_file($file)) {
            throw new RuntimeException("Put the doctors file here first: {$file}");
        }

        $output = isset($this->command) ? $this->command->getOutput() : new NullOutput;

        if (Artisan::call('doctors:import', ['file' => $file], $output) !== 0) {
            throw new RuntimeException('The doctors file could not be used, so nothing was imported.');
        }
    }
}
