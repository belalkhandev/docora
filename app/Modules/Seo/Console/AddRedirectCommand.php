<?php

declare(strict_types=1);

namespace App\Modules\Seo\Console;

use App\Modules\Seo\Models\Redirect;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class AddRedirectCommand extends Command
{
    protected $signature = 'seo:redirect {from : Old path, e.g. /doctors/old-slug} {to : New path or URL} {--status=301}';

    protected $description = 'Create or update a permanent redirect for a changed URL';

    public function handle(): int
    {
        $from = '/'.ltrim((string) $this->argument('from'), '/');

        Redirect::query()->updateOrCreate(['from_path' => $from], [
            'to_path' => (string) $this->argument('to'),
            'status_code' => (int) $this->option('status'),
        ]);

        Cache::forget('redirect.'.md5($from));

        $this->info("Redirect saved: {$from} → {$this->argument('to')}");

        return self::SUCCESS;
    }
}
