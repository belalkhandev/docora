<?php

namespace App\Modules\Site\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class MoveFilesToR2Command extends Command
{
    /** The folder on this server => the folder in the bucket. */
    private const array FOLDERS = ['app/private' => 'private', 'app/public' => 'storage'];

    protected $signature = 'files:to-r2';

    protected $description = 'Check that Cloudflare R2 works and copy the uploaded files of this server to it';

    public function handle(): int
    {
        $r2 = Storage::disk('r2');

        if (! $this->works($r2)) {
            $this->error('R2 does not work with these settings. The log says why. Nothing was copied.');

            return self::FAILURE;
        }

        $copied = $there = $failed = 0;

        foreach (self::FOLDERS as $folder => $root) {
            $here = Storage::build(['driver' => 'local', 'root' => storage_path($folder)]);

            foreach ($here->allFiles() as $path) {
                if (str_starts_with(basename($path), '.') || preg_match('~^w\d+/~', $path) === 1) {
                    continue;
                }

                $target = "{$root}/{$path}";
                $size = $here->size($path);

                if ($r2->fileExists($target) && $r2->size($target) === $size) {
                    $there++;
                } elseif ($r2->put($target, (string) $here->get($path)) && $r2->size($target) === $size) {
                    $copied++;
                } else {
                    $failed++;
                    $this->error("Not copied: {$folder}/{$path}");
                }
            }
        }

        $this->info("R2 works. Copied {$copied}, already there {$there}, failed {$failed}. The files on this server were not deleted.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function works(FilesystemAdapter $r2): bool
    {
        $path = 'check/'.Str::random(20).'.txt';

        return $r2->put($path, 'Docora') && $r2->get($path) === 'Docora' && $r2->delete($path) && ! $r2->fileExists($path);
    }
}
