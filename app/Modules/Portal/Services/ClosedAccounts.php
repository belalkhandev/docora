<?php

namespace App\Modules\Portal\Services;

use App\Modules\Portal\Models\ClosedPatientAccount;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/** Doctors and clinics keep their records when a patient deletes the account, so the patient's side hides them by date. */
final class ClosedAccounts
{
    public function close(string $phone): void
    {
        ClosedPatientAccount::query()->updateOrCreate(['phone' => $phone], ['closed_at' => now()]);
    }

    public function closedAt(string $phone): ?CarbonInterface
    {
        return ClosedPatientAccount::query()->where('phone', $phone)->first()?->closed_at;
    }

    /**
     * Leaves out what is older than the deletion.
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public function hideOld(Builder $query, string $phone, string $column = 'created_at'): Builder
    {
        $closedAt = $this->closedAt($phone);

        return $closedAt === null ? $query : $query->where($column, '>', $closedAt);
    }
}
