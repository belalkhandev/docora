<?php

namespace App\Modules\Doctors\Console;

use App\Modules\Doctors\Services\DoctorImporter;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class ImportDoctorsCommand extends Command
{
    protected $signature = 'doctors:import
        {file : The JSON file with the doctors}
        {--dry-run : Only show what would happen}
        {--undo : Remove the profiles of this source that nobody claimed}
        {--force : Do not ask before removing}';

    protected $description = 'Add doctors without an account from a JSON file, or remove them again';

    public function handle(DoctorImporter $importer): int
    {
        try {
            $file = $importer->read($this->argument('file'));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($this->option('undo')) {
            return $this->undo($importer, $file['source']);
        }

        $counts = [];
        $report = function (string $result, string $key, string $note) use (&$counts): void {
            $counts[$result] = ($counts[$result] ?? 0) + 1;
            $line = "[{$result}] {$key}: {$note}";

            in_array($result, ['failed', 'photo failed'], true) ? $this->warn($line) : $this->line($line);
        };

        $this->option('dry-run') ? $importer->preview($file, $report) : $importer->import($file, $report);

        $this->newLine();
        $this->table(['Result', 'Count'], array_map(null, array_keys($counts), array_values($counts)));

        if ($this->option('dry-run')) {
            $this->info('Nothing was saved and no photo was downloaded. Run it again without --dry-run to import.');
        }

        return self::SUCCESS;
    }

    private function undo(DoctorImporter $importer, string $source): int
    {
        $rows = $importer->removable($source);

        foreach ($rows as $row) {
            $this->line("{$row->source_key}: {$row->doctor->slug}");
        }

        $this->info("{$rows->count()} imported profiles of \"{$source}\" can be removed. Claimed profiles stay.");

        if ($this->option('dry-run') || $rows->isEmpty()) {
            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Remove these profiles and their photos for good?')) {
            return self::FAILURE;
        }

        $this->info("Removed {$importer->undo($source)} profiles.");

        return self::SUCCESS;
    }
}
