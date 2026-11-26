<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Jobs;

use App\Modules\Organizations\Services\OrgCatalogService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ImportOrgMedicines implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $organizationId, public ?int $userId, public string $token) {}

    public function handle(OrgCatalogService $catalog): void
    {
        $catalog->import($this->organizationId, $this->userId, $this->token);
    }
}
