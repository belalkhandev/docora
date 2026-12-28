<?php

namespace App\Modules\Portal\Actions;

use App\Modules\Portal\Models\PatientSession;
use App\Modules\Portal\Services\ClosedAccounts;
use App\Modules\Portal\Services\PortalRecords;
use Illuminate\Support\Facades\DB;

final readonly class DeletePatientAccountAction
{
    public function __construct(private PortalRecords $records, private ClosedAccounts $closed) {}

    /** Cancels the coming visits, ends every sign-in of the number and hides the old records from it. */
    public function handle(string $phone): void
    {
        DB::transaction(function () use ($phone): void {
            foreach ($this->records->appointments($phone)['upcoming'] as $visit) {
                if ($visit['can_cancel']) {
                    $this->records->cancel($phone, $visit['id']);
                }
            }

            PatientSession::query()->where('phone', $phone)->delete();
            $this->closed->close($phone);
        });
    }
}
