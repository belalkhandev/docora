<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Support\OrgScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Counts only, grouped by doctor and month. No organization ever sees a patient, a prescription or an appointment,
 * and activity before a doctor joined is not counted.
 */
final readonly class OrgReportService
{
    public const int MONTHS = 6;

    public function __construct(private OrgBillingService $billing) {}

    /** @return array{summary: array<string, int|null>, months: list<string>, doctors: list<array<string, mixed>>|null} */
    public function build(OrgScope $scope): array
    {
        $organization = $scope->organization;
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(self::MONTHS - 1);
        $months = array_map(fn (int $offset): string => $start->addMonths($offset)->format('Y-m'), range(0, self::MONTHS - 1));
        $subscriptions = $this->billing->subscriptions($organization->id)->filter(fn ($subscription): bool => $subscription->isRunning());

        $summary = [
            'doctors' => $organization->memberships()->where('status', MembershipStatus::Active->value)->count(),
            'seats' => (int) $subscriptions->sum('seats'),
            'seats_used' => (int) $subscriptions->sum('used'),
            'catalog' => $organization->type->can(OrgCapability::Medicines)
                ? (int) DB::table('drugs')->where('organization_id', $organization->id)->where('is_active', true)->count()
                : null,
        ];

        // Pharma companies get no per-doctor activity at all, and catalog editors see the catalog only.
        $detailed = $organization->type !== OrganizationType::Pharma && $scope->role !== OrgRole::Catalog;

        return ['summary' => $summary, 'months' => $months, 'doctors' => $detailed ? $this->perDoctor($organization->id, $start, $months) : null];
    }

    /**
     * @param  list<string>  $months
     * @return list<array<string, mixed>>
     */
    private function perDoctor(int $organizationId, CarbonImmutable $start, array $months): array
    {
        $members = OrganizationDoctor::query()
            ->with(['doctor' => fn ($query) => $query->select(['id', 'title', 'first_name', 'last_name', 'specialty_id'])->with('specialty:id,name')])
            ->where('organization_id', $organizationId)
            ->where('status', MembershipStatus::Active->value)
            ->get();

        $prescriptions = $this->counts('prescriptions', $organizationId, $start, fn ($query) => $query->where('t.status', 'finalized'));
        $appointments = $this->counts('appointments', $organizationId, $start, fn ($query) => $query->where('t.status', '!=', 'cancelled'));

        $rows = $members->map(fn (OrganizationDoctor $membership): array => $this->row($membership, $months, $prescriptions, $appointments))->all();
        usort($rows, fn (array $a, array $b): int => $b['prescriptions'] <=> $a['prescriptions']);

        return $rows;
    }

    /**
     * @param  list<string>  $months
     * @param  array<int, array<string, int>>  $prescriptions
     * @param  array<int, array<string, int>>  $appointments
     * @return array<string, mixed>
     */
    private function row(OrganizationDoctor $membership, array $months, array $prescriptions, array $appointments): array
    {
        $id = $membership->doctor_id;
        $doctor = $membership->doctor;
        $series = array_map(fn (string $month): array => [
            'month' => $month,
            'prescriptions' => $prescriptions[$id][$month] ?? 0,
            'appointments' => $appointments[$id][$month] ?? 0,
        ], $months);

        return [
            'doctor_id' => $id,
            'name' => $doctor->fullName(),
            'specialty' => $doctor->specialty?->name,
            'joined_at' => $membership->joined_at?->toIso8601String(),
            'months' => $series,
            'prescriptions' => array_sum(array_column($series, 'prescriptions')),
            'appointments' => array_sum(array_column($series, 'appointments')),
        ];
    }

    /** @return array<int, array<string, int>> doctor id => month => count */
    private function counts(string $table, int $organizationId, CarbonImmutable $start, callable $filter): array
    {
        $query = DB::table("{$table} as t")
            ->join('organization_doctor as m', fn ($join) => $join->on('m.doctor_id', '=', 't.doctor_id')->where('m.organization_id', $organizationId))
            ->where('m.status', MembershipStatus::Active->value)
            ->where('t.date', '>=', $start->toDateString())
            ->whereRaw('t.date >= DATE(m.joined_at)')
            ->groupBy('t.doctor_id', 'ym')
            ->selectRaw("t.doctor_id, DATE_FORMAT(t.date, '%Y-%m') as ym, COUNT(*) as total");
        $filter($query);

        $counts = [];
        foreach ($query->get() as $row) {
            $counts[(int) $row->doctor_id][(string) $row->ym] = (int) $row->total;
        }

        return $counts;
    }
}
